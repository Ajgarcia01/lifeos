<?php

namespace App\Enums;

enum DocumentType: string
{
    case Dni = 'dni';
    case Passport = 'passport';
    case DrivingLicense = 'driving_license';
    case Insurance = 'insurance';
    case Vehicle = 'vehicle';
    case Home = 'home';
    case Medical = 'medical';
    case Other = 'other';
}
