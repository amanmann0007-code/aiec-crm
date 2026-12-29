<?php

namespace App\Services;

use App\Models\UserLetter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use setasign\Fpdi\Fpdi;

class UserLetterPdfGenerator
{
    private const MARGIN_LEFT = 22;
    private const CONTENT_WIDTH = 166;

    public function generate(UserLetter $letter): string
    {
        $letterhead = config('company.letterhead_path', 'resources/letterheads/maan-letterhead.pdf');
        $isAbsolute = preg_match('/^([A-Za-z]:[\\\\\/]|[\\\\\/])/', $letterhead) === 1;
        $letterheadPath = realpath($isAbsolute ? $letterhead : base_path($letterhead));

        if (!$letterheadPath || !is_file($letterheadPath)) {
            throw new RuntimeException('Letterhead template not found: ' . $letterhead);
        }

        $pdf = new Fpdi();
        $pdf->SetTitle($letter->typeLabel() . ' - ' . $letter->reference_number);
        $pdf->SetAuthor(config('company.name', 'Maan Multi Skill Education Institute'));
        $pdf->SetCreator(config('company.crm_name', 'Maan MSEI'));
        $pdf->setSourceFile($letterheadPath);
        $pdf->setPageFormat('A4', 'P');

        $templateId = $pdf->importPage(1);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->useTemplate($templateId, 0, 0, 210, 297);

        $this->drawReferenceAndDate($pdf, $letter);
        $this->drawTitle($pdf, $letter);

        if ($letter->type === 'offer_letter') {
            $this->drawOfferLetter($pdf, $letter);
        } else {
            $this->drawExperienceCertificate($pdf, $letter);
        }

        $this->drawSignature($pdf);

        $directory = 'user-letters/' . $letter->user_id;
        Storage::disk('public')->makeDirectory($directory);
        $path = $directory . '/' . $letter->reference_number . '.pdf';
        $pdf->Output('F', Storage::disk('public')->path($path));

        return $path;
    }

    private function drawReferenceAndDate(Fpdi $pdf, UserLetter $letter): void
    {
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 9.5);
        $pdf->SetXY(self::MARGIN_LEFT, 78);
        $pdf->Cell(95, 6, 'Ref: ' . $this->ascii($letter->reference_number), 0, 0, 'L');
        $pdf->SetXY(132, 78);
        $pdf->Cell(56, 6, 'Date: ' . $letter->issued_at->format('d M Y'), 0, 0, 'R');
    }

    private function drawTitle(Fpdi $pdf, UserLetter $letter): void
    {
        $pdf->SetTextColor(4, 27, 82);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->SetXY(self::MARGIN_LEFT, 88);
        $pdf->Cell(self::CONTENT_WIDTH, 10, $this->ascii(strtoupper($letter->typeLabel())), 0, 1, 'C');

        $subtitle = $letter->type === 'offer_letter'
            ? 'Appointment / Employment Offer'
            : 'Certificate of Work Experience';

        $pdf->SetTextColor(120, 90, 30);
        $pdf->SetFont('Arial', 'I', 10);
        $pdf->SetXY(self::MARGIN_LEFT, 99);
        $pdf->Cell(self::CONTENT_WIDTH, 6, $subtitle, 0, 1, 'C');
    }

    private function drawOfferLetter(Fpdi $pdf, UserLetter $letter): void
    {
        $name = $this->ascii($letter->candidate_name);
        $designation = $this->ascii($letter->designation ?: ucfirst(str_replace('_', ' ', (string) $letter->user->role)));
        $typeLabel = $this->employmentTypeLabel($letter->employment_type);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', 'B', 10.5);
        $pdf->SetXY(self::MARGIN_LEFT, 110);
        $pdf->Cell(self::CONTENT_WIDTH, 6, 'To,', 0, 1, 'L');

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetXY(self::MARGIN_LEFT, 117);
        $pdf->Cell(self::CONTENT_WIDTH, 6, $name, 0, 1, 'L');

        $pdf->SetFont('Arial', '', 10);
        $pdf->SetXY(self::MARGIN_LEFT, 124);
        $pdf->Cell(self::CONTENT_WIDTH, 6, $designation . ' | ' . $typeLabel, 0, 1, 'L');

        $pdf->SetFont('Arial', 'B', 10.5);
        $pdf->SetXY(self::MARGIN_LEFT, 135);
        $pdf->Cell(self::CONTENT_WIDTH, 6, 'Subject: Offer of Employment', 0, 1, 'L');

        $pdf->SetFont('Arial', '', 10.5);
        $pdf->SetXY(self::MARGIN_LEFT, 144);
        $pdf->MultiCell(self::CONTENT_WIDTH, 6, 'Dear ' . $name . ',', 0, 'L');

        $paragraph = 'We are pleased to offer you the position of ' . $designation . ' (' . $typeLabel . ') '
            . 'at ' . $this->ascii(config('company.name', 'Maan Multi Skill Education Institute')) . '. '
            . 'Your employment will commence on ' . $this->formatDate($letter->date_of_joining) . '. '
            . 'The terms of your employment are recorded below.';

        $pdf->SetXY(self::MARGIN_LEFT, 153);
        $pdf->MultiCell(self::CONTENT_WIDTH, 6, $this->ascii($paragraph), 0, 'L');

        $this->drawDetailsTable($pdf, $letter, $pdf->GetY() + 5);

        $closingY = $pdf->GetY() + 6;
        $closing = 'Please confirm your acceptance of this offer by signing and returning a copy. '
            . 'We look forward to welcoming you to the team and wish you every success in your role.';

        $pdf->SetXY(self::MARGIN_LEFT, $closingY);
        $pdf->MultiCell(self::CONTENT_WIDTH, 6, $this->ascii($closing), 0, 'L');
    }

    private function drawExperienceCertificate(Fpdi $pdf, UserLetter $letter): void
    {
        $name = $this->ascii($letter->candidate_name);
        $designation = $this->ascii($letter->designation ?: ucfirst(str_replace('_', ' ', (string) $letter->user->role)));
        $typeLabel = $this->employmentTypeLabel($letter->employment_type);
        $start = $this->formatDate($letter->period_start);
        $end = $this->formatDate($letter->period_end);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 11);
        $pdf->SetXY(self::MARGIN_LEFT, 112);
        $pdf->Cell(self::CONTENT_WIDTH, 7, 'This is to certify that', 0, 1, 'C');

        $pdf->SetFont('Arial', 'B', 15);
        $pdf->SetXY(self::MARGIN_LEFT, 121);
        $pdf->Cell(self::CONTENT_WIDTH, 9, $name, 0, 1, 'C');

        $body = $letter->currently_working
            ? $designation . ' (' . $typeLabel . ') has been working with us since ' . $start
                . ' and is currently working here as of ' . $end . '.'
            : $designation . ' (' . $typeLabel . ') worked with us from ' . $start . ' to ' . $end . '.';

        $statement = 'This is to certify that ' . $body
            . ' During this tenure, the employee was associated with '
            . $this->ascii(config('company.name', 'Maan Multi Skill Education Institute'))
            . '. The employment particulars are recorded below.';

        $pdf->SetFont('Arial', '', 10.5);
        $pdf->SetXY(self::MARGIN_LEFT, 134);
        $pdf->MultiCell(self::CONTENT_WIDTH, 6.5, $this->ascii($statement), 0, 'L');

        $this->drawDetailsTable($pdf, $letter, $pdf->GetY() + 6);

        $closingY = $pdf->GetY() + 7;
        $closing = 'This certificate is issued at the request of the employee for official purposes. '
            . 'We wish ' . $name . ' continued success in all future Endeavours.';

        $pdf->SetXY(self::MARGIN_LEFT, $closingY);
        $pdf->MultiCell(self::CONTENT_WIDTH, 6, $this->ascii($closing), 0, 'L');
    }

    private function drawDetailsTable(Fpdi $pdf, UserLetter $letter, float $y): void
    {
        $typeLabel = $this->employmentTypeLabel($letter->employment_type);
        $rows = [
            ['Designation', $letter->designation ?: ucfirst(str_replace('_', ' ', (string) $letter->user->role))],
            ['Employment Type', $typeLabel],
            ['Monthly Salary', $letter->salary !== null ? 'INR ' . number_format((float) $letter->salary, 2) : '--'],
            ['Working Hours', $letter->working_hours ?: '--'],
            ['Date of Joining', $letter->date_of_joining ? $this->formatDate($letter->date_of_joining) : '--'],
            ['Date of Leaving', $letter->date_of_leaving
                ? $this->formatDate($letter->date_of_leaving)
                : ($letter->currently_working ? 'Currently working here' : '--')],
        ];

        if ($letter->type === 'experience_certificate') {
            $rows[] = ['Certificate Period', $this->formatDate($letter->period_start) . ' to ' . $this->formatDate($letter->period_end)];
        }

        $rowHeight = 8;
        $labelWidth = 52;
        $valueWidth = self::CONTENT_WIDTH - $labelWidth;

        foreach ($rows as $index => [$label, $value]) {
            $pdf->SetFillColor($index % 2 === 0 ? 242 : 255, $index % 2 === 0 ? 245 : 255, $index % 2 === 0 ? 249 : 255);
            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetDrawColor(203, 213, 225);
            $pdf->SetLineWidth(0.2);

            $pdf->SetXY(self::MARGIN_LEFT, $y);
            $pdf->SetFont('Arial', 'B', 9.5);
            $pdf->Cell($labelWidth, $rowHeight, $this->ascii($label), 1, 0, 'L', true);

            $pdf->SetFont('Arial', '', 9.5);
            $pdf->Cell($valueWidth, $rowHeight, $this->ascii((string) $value), 1, 1, 'L', true);
            $y += $rowHeight;
        }
    }

    private function drawSignature(Fpdi $pdf): void
    {
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY(118, 212);
        $pdf->Cell(70, 6, 'For ' . $this->ascii(config('company.name', 'Maan Multi Skill Education Institute')), 0, 1, 'L');

        $pdf->SetDrawColor(71, 85, 105);
        $pdf->Line(118, 231, 188, 231);

        $pdf->SetFont('Arial', '', 9.5);
        $pdf->SetXY(118, 233);
        $pdf->Cell(70, 6, 'Director / Authorized Signatory', 0, 1, 'L');
    }

    private function employmentTypeLabel(?string $type): string
    {
        return [
            'full_time' => 'Full-time',
            'part_time' => 'Part-time',
            'internship' => 'Internship',
        ][$type] ?? '--';
    }

    private function formatDate($date): string
    {
        return $date ? $date->format('d F Y') : '--';
    }

    private function ascii(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strtr($value, [
            "\u{2018}" => "'", "\u{2019}" => "'",
            "\u{201C}" => '"', "\u{201D}" => '"',
            "\u{2013}" => '-', "\u{2014}" => '-',
            "\u{20B9}" => 'INR ', "\u{00A0}" => ' ',
        ]);

        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $value);

        return $converted === false ? preg_replace('/[^\x20-\x7E]/', '?', $value) : $converted;
    }
}
