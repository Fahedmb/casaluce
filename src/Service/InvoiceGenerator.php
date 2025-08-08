<?php

namespace App\Service;

use App\Entity\Order;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class InvoiceGenerator
{
    private $twig;
    private $projectDir;

    public function __construct(Environment $twig, string $projectDir)
    {
        $this->twig = $twig;
        $this->projectDir = $projectDir;
    }

    public function generateInvoice(Order $order): string
    {
        // Configure Dompdf with options for emoji support
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultMediaType', 'print');
        $options->set('chroot', $this->projectDir);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', true);
        $options->set('fontCache', $this->projectDir . '/var/cache/pdf-fonts');
        
        $dompdf = new Dompdf($options);
        
        // Get logo
        $logoPath = $this->projectDir . '/public/images/logo1.jpg';
        $logoData = '';
        if (file_exists($logoPath)) {
            $logoData = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
        }

        // Prepare template variables
        $templateVars = [
            'order' => $order,
            'companyInfo' => [
                'name' => 'CasaLuce',
                'address' => '123 Rue du Bizert',
                'city' => 'Boumhel ,tunis',
                'phone' => '01 23 45 67 89',
                'email' => 'contact@casaluce.tn',
                'siret' => '123 456 789 00001',
                'tva' => 'FR12345678900'
            ],
            'logo' => $logoData
        ];
        
        // Render template with Twig
        $html = $this->twig->render('admin/pdf/invoice.html.twig', $templateVars);
        
        // Load HTML and generate PDF
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();
        
        return $dompdf->output();
    }
}
