<?php

namespace App\Support;

enum RegistrationStatus: string
{
    case Open = 'Pendaftaran Dibuka';
    case Upcoming = 'Pendaftaran Belum Dibuka';
    case Closed = 'Pendaftaran Ditutup';
    case Unavailable = 'Pendaftaran Belum Tersedia';
}
