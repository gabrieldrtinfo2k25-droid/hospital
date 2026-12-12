<?php
function emitirPdf($linhas, $id)
{
    $texto = [];
    foreach ($linhas as $linha) {
        $linha = iconv("UTF-8", "Windows-1252//TRANSLIT", $linha);
        foreach (explode("\n", wordwrap(str_replace("\r", "", $linha), 78, "\n", true)) as $parte) {
            $texto[] = strtr($parte, ["\\" => "\\\\", "(" => "\\(", ")" => "\\)"]);
        }
    }
    $objetos = [1 => "<< /Type /Catalog /Pages 2 0 R >>", 3 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>"];
    $paginas = [];
    foreach (array_chunk($texto, 50) as $i => $pagina) {
        $n = 4 + $i * 2;
        $paginas[] = "$n 0 R";
        $conteudo = "BT /F1 10 Tf 14 TL 44 790 Td\n";
        foreach ($pagina as $linha) {
            $conteudo .= "($linha) Tj T*\n";
        }
        $conteudo .= "ET";
        $objConteudo = $n + 1;
        $objetos[$n] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $objConteudo 0 R >>";
        $objetos[$objConteudo] = "<< /Length " . strlen($conteudo) . " >>\nstream\n$conteudo\nendstream";
    }
    $objetos[2] = "<< /Type /Pages /Count " . count($paginas) . " /Kids [" . implode(" ", $paginas) . "] >>";
    ksort($objetos);
    $pdf = "%PDF-1.4\n";
    $indice = "0000000000 65535 f \n";
    foreach ($objetos as $n => $objeto) {
        $indice .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= "$n 0 obj\n$objeto\nendobj\n";
    }
    $inicio = strlen($pdf);
    $total = count($objetos) + 1;
    $pdf .= "xref\n0 $total\n$indice" . "trailer\n<< /Size $total /Root 1 0 R >>\nstartxref\n$inicio\n%%EOF";
    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename=atendimento-" . (int)$id . ".pdf");
    echo $pdf;
}
