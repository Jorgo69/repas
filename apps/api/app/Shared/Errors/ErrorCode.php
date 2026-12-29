<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Tous les codes d'erreur de l'API, avec leur réponse HTTP et leur phrase par défaut, affichable telle quelle.
 */

declare(strict_types=1);

namespace App\Shared\Errors;

enum ErrorCode: string
{
    case MissingDeviceId = 'missing_device_id';
    case MissingRequestId = 'missing_request_id';
    case MissingIdempotencyKey = 'missing_idempotency_key';
    case SessionExpired = 'session_expired';
    case WrongCredentials = 'wrong_credentials';
    case RoleRequired = 'role_required';
    case NotFound = 'not_found';
    case SoldOut = 'sold_out';
    case SaleClosed = 'sale_closed';
    case AlreadyTaken = 'already_taken';
    case AlreadyExists = 'already_exists';
    case WrongStep = 'wrong_step';
    case ChangedMeanwhile = 'changed_meanwhile';
    case KeyReused = 'key_reused';
    case LinkExpired = 'link_expired';
    case InvalidFields = 'invalid_fields';
    case TooFar = 'too_far';
    case LimitPerCustomer = 'limit_per_customer';
    case WrongCode = 'wrong_code';
    case ContactNotAllowed = 'contact_not_allowed';
    case SlowDown = 'slow_down';
    case ServerError = 'server_error';
    case PaymentUnavailable = 'payment_unavailable';

    /** Réponse HTTP associée. */
    public function status(): int
    {
        return match ($this) {
            self::MissingDeviceId, self::MissingRequestId, self::MissingIdempotencyKey => 400,
            self::SessionExpired, self::WrongCredentials => 401,
            self::RoleRequired => 403,
            self::NotFound => 404,
            self::SoldOut, self::SaleClosed, self::AlreadyTaken, self::AlreadyExists, self::WrongStep, self::ChangedMeanwhile, self::KeyReused => 409,
            self::LinkExpired => 410,
            self::InvalidFields, self::TooFar, self::LimitPerCustomer, self::WrongCode, self::ContactNotAllowed => 422,
            self::SlowDown => 429,
            self::ServerError => 500,
            self::PaymentUnavailable => 503,
        };
    }

    /** Phrase montrée quand aucune phrase plus précise n'est donnée. */
    public function message(): string
    {
        return match ($this) {
            self::MissingDeviceId, self::MissingRequestId, self::MissingIdempotencyKey => 'Cet appel est incomplet. Rechargez la page.',
            self::SessionExpired => 'Reconnectez-vous pour continuer.',
            self::WrongCredentials => 'Email, mot de passe ou code incorrect.',
            self::RoleRequired => 'Votre rôle ne permet pas cette action.',
            self::NotFound => 'Introuvable.',
            self::SoldOut => 'Ce plat vient d’être épuisé.',
            self::SaleClosed => 'Les commandes sont fermées.',
            self::AlreadyTaken => 'Quelqu’un s’en occupe déjà.',
            self::AlreadyExists => 'Cela existe déjà.',
            self::WrongStep => 'Cette action n’est plus possible à cette étape.',
            self::ChangedMeanwhile => 'Modifié entre-temps. Rechargez la page.',
            self::KeyReused => 'Cette action a déjà été envoyée avec un autre contenu.',
            self::LinkExpired => 'Ce lien ne fonctionne plus.',
            self::InvalidFields => 'Vérifiez les champs signalés.',
            self::TooFar => 'Cette adresse est trop loin pour cette vendeuse.',
            self::LimitPerCustomer => 'Vous avez atteint le maximum par personne.',
            self::WrongCode => 'Code incorrect.',
            self::ContactNotAllowed => 'Enlevez le numéro, l’email ou le lien.',
            self::SlowDown => 'Trop d’essais. Attendez un peu.',
            self::ServerError => 'Une erreur est survenue chez nous. Réessayez.',
            self::PaymentUnavailable => 'Le paiement est indisponible pour le moment.',
        };
    }
}
