<?php

// W3C Standard CSS Pixel DPI (Change to 72 if your specific CAM software expects older Illustrator scaling)

define('SVG_DPI', 96);



function convertToPx($val) {

    $val = trim($val);

    if (preg_match('/^([-+]?[0-9]*\.?[0-9]+)\s*(mm|cm|in|pt|pc|px)?$/i', $val, $m)) {

        $num = (float)$m[1];

        $unit = strtolower($m[2] ?? 'px');

        switch($unit) {

            case 'in': return $num * SVG_DPI;

            case 'mm': return $num * (SVG_DPI / 25.4);

            case 'cm': return $num * (SVG_DPI / 2.54);

            case 'pt': return $num * (SVG_DPI / 72);

            case 'pc': return $num * (SVG_DPI / 6); // 1pc = 12pt

            default: return $num; // Assumes px if no unit

        }

    }

    return 0;

}



// Handle the file upload and patching process

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['svg_file'])) {

    $file = $_FILES['svg_file'];



    if ($file['error'] === UPLOAD_ERR_OK) {

        $svgContent = file_get_contents($file['tmp_name']);



        $dom = new DOMDocument();

        $dom->preserveWhiteSpace = false;

        $dom->formatOutput = true;

        

        libxml_use_internal_errors(true);

        $dom->loadXML($svgContent);

        libxml_clear_errors();



        // 1. Remove <defs> and <metadata>

        foreach (['defs', 'metadata'] as $tag) {

            $elements = $dom->getElementsByTagName($tag);

            while ($elements->length > 0) {

                $el = $elements->item(0);

                $el->parentNode->removeChild($el);

            }

        }



        $xpath = new DOMXPath($dom);



        // 2. Remove 'class' attributes

        $elementsWithClass = $xpath->query('//*[@class]');

        foreach ($elementsWithClass as $el) {

            $el->removeAttribute('class');

        }



        // --- STEP A: CALCULATE GLOBAL PIXEL SCALE ---

        $svgRoot = $dom->getElementsByTagName('svg')->item(0);

        

        $wStr = $svgRoot->getAttribute('width');

        $hStr = $svgRoot->getAttribute('height');

        $vbStr = $svgRoot->getAttribute('viewBox');

        

        $vb = [0, 0, 100, 100]; // Fallback viewBox

        if ($vbStr) {

            $parts = preg_split('/[\s,]+/', trim($vbStr));

            if (count($parts) >= 4) $vb = array_map('floatval', $parts);

        }

        

        $targetW = convertToPx($wStr);

        $targetH = convertToPx($hStr);

        

        // If width/height missing, rely on viewBox

        if (!$targetW && $vb[2]) $targetW = $vb[2];

        if (!$targetH && $vb[3]) $targetH = $vb[3];



        // Global scale to map internal viewBox units to absolute 1:1 Pixels

        $globalScaleX = $vb[2] ? $targetW / $vb[2] : 1;

        $globalScaleY = $vb[3] ? $targetH / $vb[3] : 1;



        // Base Cumulative Transform Matrix (CTM) including the ViewBox offset and Pixel Scale

        $rootCtm = [

            $globalScaleX, 0, 

            0, $globalScaleY, 

            -$vb[0] * $globalScaleX, -$vb[1] * $globalScaleY

        ];



        // 3. Convert <path> to <circle> and bake ALL transforms

        $paths = $dom->getElementsByTagName('path');

        $pathsArray = [];

        foreach ($paths as $path) {

            $pathsArray[] = $path;

        }



        foreach ($pathsArray as $path) {

            $d = $path->getAttribute('d');

            if (!$d) continue;



            // Find local center and radius from path commands

            preg_match_all('/([a-zA-Z])([^a-zA-Z]*)/', $d, $commands);

            

            $currX = 0; $currY = 0;

            $minX = INF; $maxX = -INF;

            $minY = INF; $maxY = -INF;

            $hasPoints = false;



            for ($i = 0; $i < count($commands[0]); $i++) {

                $cmd = $commands[1][$i];

                preg_match_all('/[-+]?[0-9]*\.?[0-9]+(?:[eE][-+]?[0-9]+)?/', $commands[2][$i], $numMatches);

                $args = $numMatches[0];



                if (empty($args) && strtolower($cmd) !== 'z') continue;



                if ($cmd == 'M' || $cmd == 'L') {

                    for ($j = 0; $j < count($args); $j+=2) {

                        if(!isset($args[$j+1])) break;

                        $currX = (float)$args[$j];

                        $currY = (float)$args[$j+1];

                        $minX = min($minX, $currX); $maxX = max($maxX, $currX);

                        $minY = min($minY, $currY); $maxY = max($maxY, $currY);

                        $hasPoints = true;

                    }

                } elseif ($cmd == 'm' || $cmd == 'l') {

                    for ($j = 0; $j < count($args); $j+=2) {

                        if(!isset($args[$j+1])) break;

                        $currX += (float)$args[$j];

                        $currY += (float)$args[$j+1];

                        $minX = min($minX, $currX); $maxX = max($maxX, $currX);

                        $minY = min($minY, $currY); $maxY = max($maxY, $currY);

                        $hasPoints = true;

                    }

                } elseif ($cmd == 'C') {

                    for ($j = 0; $j < count($args); $j+=6) {

                        if (!isset($args[$j+5])) break;

                        $currX = (float)$args[$j+4];

                        $currY = (float)$args[$j+5];

                        $minX = min($minX, $currX); $maxX = max($maxX, $currX);

                        $minY = min($minY, $currY); $maxY = max($maxY, $currY);

                        $hasPoints = true;

                    }

                } elseif ($cmd == 'c') {

                    for ($j = 0; $j < count($args); $j+=6) {

                        if (!isset($args[$j+5])) break;

                        $currX += (float)$args[$j+4];

                        $currY += (float)$args[$j+5];

                        $minX = min($minX, $currX); $maxX = max($maxX, $currX);

                        $minY = min($minY, $currY); $maxY = max($maxY, $currY);

                        $hasPoints = true;

                    }

                }

            }



            if (!$hasPoints) continue;



            $localCx = ($minX + $maxX) / 2;

            $localCy = ($minY + $maxY) / 2;

            $localR = max($maxX - $minX, $maxY - $minY) / 2;

            if ($localR == 0) $localR = 0.5;



            // Walk up DOM and collect group transforms

            $node = $path;

            $transforms = [];

            while ($node && $node->nodeType == XML_ELEMENT_NODE && $node->tagName !== 'svg') {

                if ($node->hasAttribute('transform')) {

                    array_unshift($transforms, $node->getAttribute('transform'));

                }

                $node = $node->parentNode;

            }



            // Start with our Global Root Scale instead of the identity matrix

            $ctm = $rootCtm; 

            

            foreach ($transforms as $tStr) {

                $m2 = [1, 0, 0, 1, 0, 0];

                if (preg_match('/matrix\s*\(([^)]+)\)/', $tStr, $m)) {

                    $parts = preg_split('/[\s,]+/', trim($m[1]));

                    if (count($parts) >= 6) $m2 = array_map('floatval', $parts);

                } elseif (preg_match('/scale\s*\(([^)]+)\)/', $tStr, $m)) {

                    $parts = preg_split('/[\s,]+/', trim($m[1]));

                    $sx = (float)$parts[0];

                    $sy = isset($parts[1]) ? (float)$parts[1] : $sx;

                    $m2 = [$sx, 0, 0, $sy, 0, 0];

                }



                $m1 = $ctm;

                $ctm = [

                    $m1[0]*$m2[0] + $m1[2]*$m2[1],          // a

                    $m1[1]*$m2[0] + $m1[3]*$m2[1],          // b

                    $m1[0]*$m2[2] + $m1[2]*$m2[3],          // c

                    $m1[1]*$m2[2] + $m1[3]*$m2[3],          // d

                    $m1[0]*$m2[4] + $m1[2]*$m2[5] + $m1[4], // e

                    $m1[1]*$m2[4] + $m1[3]*$m2[5] + $m1[5]  // f

                ];

            }



            // Apply final CTM

            $worldCx = $ctm[0] * $localCx + $ctm[2] * $localCy + $ctm[4];

            $worldCy = $ctm[1] * $localCx + $ctm[3] * $localCy + $ctm[5];

            

            $scaleX = sqrt($ctm[0]*$ctm[0] + $ctm[1]*$ctm[1]);

            $scaleY = sqrt($ctm[2]*$ctm[2] + $ctm[3]*$ctm[3]);

            $worldR = $localR * (($scaleX + $scaleY) / 2);



            $circle = $dom->createElement('circle');

            $circle->setAttribute('cx', round($worldCx, 4));

            $circle->setAttribute('cy', round($worldCy, 4));

            $circle->setAttribute('r', round($worldR, 4));



            if ($path->hasAttribute('style')) {

                $circle->setAttribute('style', $path->getAttribute('style'));

            } elseif ($path->hasAttribute('fill')) {

                $circle->setAttribute('fill', $path->getAttribute('fill'));

            } else {

                $circle->setAttribute('fill', '#000000');

            }



            $path->parentNode->replaceChild($circle, $path);

        }



        // 4. Flatten Document Attributes

        $elementsWithTransform = $xpath->query('//*[@transform]');

        foreach ($elementsWithTransform as $el) {

            $el->removeAttribute('transform');

        }



        // Force root SVG tags to standard 1:1 Pixels to fix CAM software mixed-reference bugs

        $svgRoot->setAttribute('width', round($targetW, 4) . 'px');

        $svgRoot->setAttribute('height', round($targetH, 4) . 'px');

        $svgRoot->setAttribute('viewBox', '0 0 ' . round($targetW, 4) . ' ' . round($targetH, 4));



        $patchedSvg = $dom->saveXML();



        // Download headers

        header('Content-Type: image/svg+xml');

        header('Content-Disposition: attachment; filename="patch_' . basename($file['name']) . '"');

        header('Content-Length: ' . strlen($patchedSvg));



        echo $patchedSvg;

        exit;

    } else {

        $errorMessage = "Error uploading file. Please try again.";

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Universal SVG Patcher V3</title>

    <style>

        body { font-family: sans-serif; padding: 40px; background-color: #f4f4f9; color: #333; }

        .container { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }

        h1 { font-size: 20px; margin-bottom: 20px; }

        .form-group { margin-bottom: 20px; }

        input[type="file"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; }

        button { background-color: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }

        button:hover { background-color: #0056b3; }

        .error { color: red; margin-bottom: 15px; }

    </style>

</head>

<body>



<div class="container">

    <h1>CD Rhinestone SVG Patcher</h1>

    

    <?php if (isset($errorMessage)): ?>

        <div class="error"><?= htmlspecialchars($errorMessage) ?></div>

    <?php endif; ?>



    <form action="" method="post" enctype="multipart/form-data">

        <div class="form-group">

            <input type="file" name="svg_file" accept=".svg" required>

        </div>

        <button type="submit">Upload and Patch SVG</button>

    </form>


</div>



</body>

</html>