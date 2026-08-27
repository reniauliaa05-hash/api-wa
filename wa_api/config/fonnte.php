<?php
// functions/fonnte.php

function kirimWhatsApp($nomor, $pesan) {
    // GANTI DENGAN TOKEN FONNTE ANDA
    $fonnte_token = "yfxtoYucogjTeeBr1RDu";
    
    $url = 'https://api.fonnte.com/send';

    $data = [
        'target' => $nomor,
        'message' => $pesan,
        'countryCode' => '62'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: ' . $fonnte_token
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return $response;
}
?>
