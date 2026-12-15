<?php

namespace App\Enums;

enum OutboxKind: string
{
    case AdminNewInquiry = 'admin_new_inquiry';
    case GuestAcknowledgement = 'guest_acknowledgement';
}
