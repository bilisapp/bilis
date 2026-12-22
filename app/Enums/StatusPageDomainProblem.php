<?php

namespace App\Enums;

/**
 * Why a status page's domain is not (or no longer) working.
 */
enum StatusPageDomainProblem: string
{
    /** DNS did not answer; says nothing about the records. */
    case LookupFailed = 'lookup_failed';

    /** The domain does not point at us. */
    case NotPointing = 'not_pointing';

    /** The ownership record is missing or carries another code. */
    case NotOwned = 'not_owned';

    /** Another page proved the same domain and still does. */
    case Taken = 'taken';

    /** DNS is right, but https does not answer with this page yet. */
    case NoCertificate = 'no_certificate';

    /** The records were gone for too long and the domain was switched off. */
    case SwitchedOff = 'switched_off';
}
