<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Modules\Employees\Models\Employee;

/**
 * Un compte peut-il se connecter ? Le compte doit être actif et, pour un salarié,
 * sa fiche aussi : désactiver un salarié (départ, synchronisation RHFlow) coupe
 * l'accès à GPFlow, sur le web comme sur l'application mobile. Un compte dont la
 * société a été supprimée est refusé lui aussi : il n'a plus rien à afficher.
 */
class EtatCompte
{
    public const MESSAGE_DESACTIVE = 'Votre compte a été désactivé. Contactez votre responsable.';

    public const MESSAGE_SANS_SOCIETE = "Ce compte n'est plus rattaché à aucune entreprise. Contactez votre administrateur.";

    /** Motif du blocage, ou null si le compte peut se connecter. */
    public static function motifBlocage(?User $user): ?string
    {
        if (!$user) {
            return self::MESSAGE_DESACTIVE;
        }
        if ((int) ($user->getAttributes()['is_active'] ?? 1) === 0) {
            return self::MESSAGE_DESACTIVE;
        }
        if ($user->type === 'employee') {
            $ficheActive = Employee::where('user_id', $user->id)->value('is_active');
            if ($ficheActive !== null && (int) $ficheActive === 0) {
                return self::MESSAGE_DESACTIVE;
            }
        }
        if (self::sansSociete($user)) {
            return self::MESSAGE_SANS_SOCIETE;
        }

        return null;
    }

    /**
     * Compte d'une société qui n'existe plus (supprimée) : son tableau de bord n'a plus de
     * société à afficher. Un compte « company » sans company_id reste valable tant qu'une
     * société le désigne comme responsable (user_id) : c'est l'état d'un compte créé par le
     * super-admin avant sa configuration.
     */
    public static function sansSociete(User $user): bool
    {
        if (!in_array($user->type, ['company', 'hr', 'employee'], true)) {
            return false;
        }

        $companyId = $user->getAttributes()['company_id'] ?? null;
        if ($companyId && Company::whereKey($companyId)->exists()) {
            return false;
        }
        if ($user->type === 'company') {
            return !Company::where('user_id', $user->id)->exists();
        }

        // RH ou salarié : rattaché à une société supprimée (sans company_id, on ne conclut pas)
        return $companyId !== null;
    }

    /** Le compte doit-il choisir son propre mot de passe avant d'aller plus loin ? */
    public static function motDePasseAChanger(?User $user): bool
    {
        return $user !== null && (bool) ($user->getAttributes()['must_change_password'] ?? false);
    }
}
