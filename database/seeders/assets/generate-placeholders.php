<?php

/**
 * Script para gerar imagens placeholder para os seeders.
 *
 * Execute uma vez para criar as imagens:
 * php database/seeders/assets/generate-placeholders.php
 *
 * Requer a extensão GD do PHP.
 */

$baseDir = __DIR__;
$logosDir = $baseDir . '/logos';
$iconsDir = $baseDir . '/icons';

// Criar diretórios se não existirem
if (!is_dir($logosDir)) mkdir($logosDir, 0755, true);
if (!is_dir($iconsDir)) mkdir($iconsDir, 0755, true);

// Entities (Departamentos)
$entities = [
    'area-1' => ['name' => 'A1', 'color' => '#1a73e8'],
    'area-2' => ['name' => 'A2', 'color' => '#34a853'],
    'area-3' => ['name' => 'A3', 'color' => '#fbbc04'],
    'area-4' => ['name' => 'A4', 'color' => '#ea4335'],
    'area-5' => ['name' => 'A5', 'color' => '#9c27b0'],
];

// Tenants (Empresas)
$tenants = [
    'empresa-1' => ['name' => 'E1', 'color' => '#1a73e8'],
    'empresa-2' => ['name' => 'E2', 'color' => '#34a853'],
    'empresa-3' => ['name' => 'E3', 'color' => '#ea4335'],
];

echo "Gerando imagens placeholder...\n\n";

// Gerar logos de entities (200x200)
foreach ($entities as $slug => $data) {
    $filename = $logosDir . '/' . $slug . '.png';
    generateImage($filename, 200, 200, $data['color'], $data['name']);
    echo "✓ Logo entity: {$slug}.png\n";
}

// Gerar logos de tenants (200x200)
foreach ($tenants as $slug => $data) {
    $filename = $logosDir . '/' . $slug . '.png';
    generateImage($filename, 200, 200, $data['color'], $data['name']);
    echo "✓ Logo tenant: {$slug}.png\n";
}

// Gerar icons de tenants (64x64)
foreach ($tenants as $slug => $data) {
    $filename = $iconsDir . '/' . $slug . '.png';
    generateImage($filename, 64, 64, $data['color'], $data['name'][0]);
    echo "✓ Icon tenant: {$slug}.png\n";
}

echo "\n✅ Todas as imagens foram geradas com sucesso!\n";

/**
 * Gera uma imagem com fundo colorido e texto centralizado.
 */
function generateImage(string $filename, int $width, int $height, string $hexColor, string $text): void
{
    // Criar imagem
    $image = imagecreatetruecolor($width, $height);

    // Converter hex para RGB
    $hex = ltrim($hexColor, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // Cores
    $bgColor = imagecolorallocate($image, $r, $g, $b);
    $textColor = imagecolorallocate($image, 255, 255, 255);

    // Preencher fundo
    imagefill($image, 0, 0, $bgColor);

    // Adicionar texto centralizado
    $fontSize = $width > 100 ? 5 : 3;
    $fontWidth = imagefontwidth($fontSize);
    $fontHeight = imagefontheight($fontSize);
    $textWidth = $fontWidth * strlen($text);
    $textHeight = $fontHeight;

    $x = ($width - $textWidth) / 2;
    $y = ($height - $textHeight) / 2;

    imagestring($image, $fontSize, (int)$x, (int)$y, $text, $textColor);

    // Salvar como PNG
    imagepng($image, $filename);
    imagedestroy($image);
}
