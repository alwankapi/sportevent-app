<?php

return [
    // Naikkan saat teks pemberitahuan privasi berubah; tersimpan bersama persetujuan tiap pengajuan.
    'privacy_policy_version' => '2026-12-01',

    // Default batas jumlah pemain. Regulasi kompetisi dapat menimpa lewat $competition->settings['roster_min'|'roster_max'].
    'roster_min' => 1,
    'roster_max' => 30,

    // Batas laju (percobaan kirim valid): per IP per kompetisi, dan per nomor kontak per kompetisi.
    'limit_ip' => ['attempts' => 5, 'seconds' => 600],
    'limit_phone' => ['attempts' => 3, 'seconds' => 3600],

    // Pilihan posisi per kode/slug cabang olahraga.
    'positions' => [
        'football' => ['Kiper', 'Bek', 'Gelandang', 'Penyerang'],
        'sepak-bola' => ['Kiper', 'Bek', 'Gelandang', 'Penyerang'],
        'futsal' => ['Kiper', 'Anchor', 'Flank', 'Pivot'],
        'volleyball' => ['Setter', 'Outside Hitter', 'Middle Blocker', 'Opposite', 'Libero'],
        'default' => ['Kiper', 'Bek', 'Gelandang', 'Penyerang'],
    ],
];
