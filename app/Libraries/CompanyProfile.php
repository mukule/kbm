<?php

namespace App\Libraries;

use Config\Company;

/**
 * The business details used everywhere (page titles, logos, emails, PDFs).
 * Get it with company(). Values are plain (not escaped): escape when printing.
 */
final class CompanyProfile
{
    public readonly string $name;
    public readonly string $shortName;
    public readonly string $address;
    public readonly string $phone;
    public readonly string $email;
    public readonly string $website;
    /** Uploaded logo file name (in Config\Company::$uploadDir), or '' for the built-in logos. */
    public readonly string $logo;

    public function __construct(array $row, private Company $config)
    {
        $pick = static fn ($key, string $fallback): string => trim((string) ($row[$key] ?? '')) !== '' ? trim((string) $row[$key]) : $fallback;

        $this->name      = $pick('name', $config->name);
        $this->shortName = $pick('short_name', $config->shortName);
        // Optional fields: an empty value in the row means "leave it off".
        $this->address = $row ? trim((string) ($row['address'] ?? '')) : $config->address;
        $this->phone   = $row ? trim((string) ($row['phone'] ?? '')) : $config->phone;
        $this->email   = $row ? trim((string) ($row['email'] ?? '')) : $config->email;
        $this->website = $row ? trim((string) ($row['website'] ?? '')) : $config->website;

        $logo = (string) ($row['logo'] ?? '');
        $this->logo = (preg_match('/^logo-[a-f0-9]{16}\.png$/', $logo) && is_file($this->uploadPath($logo))) ? $logo : '';
    }

    public function uploadPath(string $file): string
    {
        return FCPATH . $this->config->uploadDir . DIRECTORY_SEPARATOR . $file;
    }

    public function hasCustomLogo(): bool
    {
        return $this->logo !== '';
    }

    /** Public path (relative to public/) of the logo for web pages. */
    public function logoAsset(): string
    {
        return $this->logo !== '' ? $this->config->uploadDir . '/' . $this->logo : $this->config->defaultWebLogo;
    }

    /** URL of the logo for web pages, with a version so browsers pick up a new upload. */
    public function logoUrl(): string
    {
        $path = $this->logoAsset();

        return base_url($path) . (is_file(FCPATH . $path) ? '?v=' . filemtime(FCPATH . $path) : '');
    }

    /** URL for the browser tab icon. */
    public function faviconUrl(): string
    {
        return $this->logo !== '' ? $this->logoUrl() : base_url($this->config->defaultDocLogo);
    }

    /** URL of the logo that documents use (for previews). */
    public function docLogoUrl(): string
    {
        return $this->logo !== '' ? $this->logoUrl() : base_url($this->config->defaultDocLogo);
    }

    /** File-system path of the logo for PDFs. */
    public function logoFile(): string
    {
        return $this->logo !== '' ? $this->uploadPath($this->logo) : FCPATH . $this->config->defaultDocLogo;
    }

    /** "Tel: … · Email: … · site" (only the parts that are filled in). */
    public function contacts(string $sep = ' · '): string
    {
        return implode($sep, array_filter([
            $this->phone !== '' ? 'Tel: ' . $this->phone : '',
            $this->email !== '' ? 'Email: ' . $this->email : '',
            $this->website,
        ]));
    }

    /** Address, phone, email, website in one line. */
    public function contactLine(string $sep = ' · '): string
    {
        return implode($sep, array_filter([$this->address, $this->phone, $this->email, $this->website]));
    }

    /** Centred letterhead for customer PDFs (mPDF): logo, name, address, contacts, blue rule. Inline styles. */
    public function pdfLetterhead(): string
    {
        $e = static fn ($v) => esc((string) $v);
        $logo = $this->logoFile();

        return "<div style='text-align:center; margin:0 0 2.5mm 0; font-family:dejavusanscondensed; color:#333333;'>"
            . (is_file($logo) ? "<img src='{$e($logo)}' style='height:17mm;'>" : '')
            . "<div style='font-size:15pt; font-weight:bold; letter-spacing:0.3mm; margin-top:1.5mm;'>" . $e(mb_strtoupper($this->name)) . '</div>'
            . ($this->address !== '' ? "<div style='font-size:9pt; margin-top:0.8mm;'>{$e($this->address)}</div>" : '')
            . ($this->contacts() !== '' ? "<div style='font-size:9pt; margin-top:0.4mm;'>" . str_replace(' · ', ' &nbsp;·&nbsp; ', $e($this->contacts())) . '</div>' : '')
            . "<div style='border-bottom:0.6mm solid #089DD5; margin-top:2mm;'></div>"
            . '</div>';
    }

    /** Footer for every PDF (mPDF HTML footer): name, address, contacts, page number and date. */
    public function pdfFooter(): string
    {
        $e = static fn ($v) => esc((string) $v);
        $td = 'font-size:7pt; color:#333333;';

        return "<div style='border-top:0.2mm solid #333333; padding-top:1mm; font-family:dejavusanscondensed;'>"
            . "<table width='100%' style='border-collapse:collapse;'><tr>"
            . "<td width='80%' style='{$td}'><b>{$e($this->name)}</b>" . ($this->address !== '' ? ' · ' . $e($this->address) : '') . '<br>' . $e($this->contacts()) . '</td>'
            . "<td width='20%' style='{$td} text-align:right; vertical-align:bottom;'>Page {PAGENO} of {nb}<br>" . date('j/n/Y') . '</td>'
            . '</tr></table></div>';
    }
}
