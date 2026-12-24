<?php

namespace App\Services;

use App\Exceptions\ResumeExtractionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use ZipArchive;

class ResumeTextExtractor
{
    private const MAX_TEXT_LENGTH = 100000;

    public function extract(UploadedFile $file): string
    {
        $extension = Str::lower($file->getClientOriginalExtension());

        try {
            $text = match ($extension) {
                'pdf' => $this->extractPdf($file->getPathname()),
                'docx' => $this->extractDocx($file->getPathname()),
                default => throw new ResumeExtractionException('Upload a searchable PDF or DOCX file.'),
            };
        } catch (ResumeExtractionException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            throw new ResumeExtractionException('The resume could not be read. Upload a valid searchable PDF or DOCX file.', previous: $exception);
        }

        $text = Str::squish($text);

        if ($text === '') {
            throw new ResumeExtractionException('No searchable text was found in the resume. Scanned documents are not supported.');
        }

        return Str::limit($text, self::MAX_TEXT_LENGTH, '');
    }

    private function extractPdf(string $path): string
    {
        $config = new Config;
        $config->setDecodeMemoryLimit(32 * 1024 * 1024);
        $config->setMaxNestingDepth(250);
        $config->setRetainImageContent(false);

        return (new Parser([], $config))->parseFile($path)->getText();
    }

    private function extractDocx(string $path): string
    {
        if (! class_exists(ZipArchive::class) || ! class_exists(\DOMDocument::class)) {
            throw new ResumeExtractionException('DOCX support requires the PHP ZIP and DOM extensions.');
        }

        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            throw new ResumeExtractionException('The DOCX file is invalid.');
        }

        try {
            $contentTypesIndex = $archive->locateName('[Content_Types].xml');
            $documentIndex = $archive->locateName('word/document.xml');
            $documentStat = $documentIndex === false ? false : $archive->statIndex($documentIndex);

            if ($contentTypesIndex === false || $documentStat === false || $documentStat['size'] > 5 * 1024 * 1024) {
                throw new ResumeExtractionException('The DOCX document content is missing or too large.');
            }

            $xml = $archive->getFromIndex($documentIndex);
        } finally {
            $archive->close();
        }

        if (! is_string($xml) || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml) === 1) {
            throw new ResumeExtractionException('The DOCX file contains unsupported XML.');
        }

        $document = new \DOMDocument;
        $document->resolveExternals = false;
        $document->substituteEntities = false;

        if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new ResumeExtractionException('The DOCX document XML is invalid.');
        }

        $textNodes = $document->getElementsByTagNameNS(
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
            't',
        );
        $text = [];

        foreach ($textNodes as $textNode) {
            $text[] = $textNode->textContent;
        }

        return implode(' ', $text);
    }
}
