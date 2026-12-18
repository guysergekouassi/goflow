<?php

namespace App\Services;

use App\Mail\NouvelleDemandeMail;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Employees\Models\Employee;
use Throwable;

/**
 * Alerte les responsables de la société (compte entreprise et RH) à chaque nouvelle demande
 * d'un salarié : absence (permission), prêt ou autre.
 *
 * - par e-mail, à l'adresse de leur compte GPFlow ;
 * - dans la cloche de GPFlow web et les notifications de l'application mobile de l'entreprise.
 *
 * Chaque alerte renvoie vers la demande. Une alerte qui échoue ne bloque jamais l'enregistrement
 * de la demande, et les e-mails partent après la réponse au salarié pour ne pas le faire attendre.
 */
class AlerteDemandeService
{
    /**
     * @param  string  $reference  identifiant de la demande dans la liste « Demandes »
     *                             (« L_12 » pour une absence enregistrée dans les congés)
     * @param  string  $sourceType classe du modèle de la demande (Leave ou Demande)
     */
    public static function nouvelleDemande(
        Employee $employee,
        ?int $auteurId,
        ?string $categorie,
        string $reference,
        string $sourceType,
        int $sourceId,
        ?string $debut,
        ?string $fin,
        ?string $motif
    ): void {
        try {
            [$titre, $nature, $type, $icone] = match ($categorie) {
                'absence' => ["Nouvelle demande d'absence", "une demande d'absence", 'Absence', 'fas fa-calendar-alt'],
                'pret'    => ['Nouvelle demande de prêt', 'une demande de prêt', 'Prêt', 'fas fa-hand-holding-usd'],
                default   => ['Nouvelle demande', 'une demande', 'Autre demande', 'fas fa-file-alt'],
            };

            $salarie = $employee->name ?: 'Un salarié';
            $periode = self::periode($debut, $fin);
            $motif   = trim((string) $motif);

            $message = trim($salarie . ' a fait ' . $nature . ' ' . $periode) . '.';
            if ($motif !== '') {
                $message .= ' Motif : « ' . Str::limit($motif, 150) . ' ».';
            }

            $actionUrl     = route('company.employees.demandes.show', $reference);
            $destinataires = self::destinataires((int) $employee->company_id, $auteurId);

            foreach ($destinataires as $user) {
                Notification::create([
                    'type'        => 'demande',
                    'title'       => $titre,
                    'message'     => $message,
                    'icon'        => $icone,
                    'color'       => 'warning',
                    'is_read'     => false,
                    'user_id'     => $user->id,
                    'sender_id'   => $auteurId,
                    'source_type' => $sourceType,
                    'source_id'   => $sourceId,
                    'action_url'  => $actionUrl,
                ]);
            }

            self::envoyerEmails($destinataires, [
                'titre'   => $titre,
                'message' => $message,
                'salarie' => $salarie,
                'type'    => $type,
                'periode' => $periode !== '' ? Str::ucfirst($periode) : null,
                'motif'   => $motif !== '' ? $motif : null,
                'societe' => Company::whereKey($employee->company_id)->value('name'),
                'url'     => $actionUrl,
            ], $reference);
        } catch (Throwable $e) {
            Log::warning('Alerte nouvelle demande non envoyée : ' . $e->getMessage(), [
                'employee_id' => $employee->id,
                'reference'   => $reference,
            ]);
        }
    }

    /**
     * Un e-mail par adresse valide. En requête web, l'envoi a lieu une fois la réponse partie
     * (le salarié n'attend pas le serveur SMTP) ; en ligne de commande, tout de suite.
     */
    private static function envoyerEmails(Collection $destinataires, array $contenu, string $reference): void
    {
        $emails = $destinataires->pluck('email')
            ->map(fn ($email) => Str::lower(trim((string) $email)))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();
        if ($emails->isEmpty()) {
            return;
        }

        $envoi = function () use ($emails, $contenu, $reference) {
            foreach ($emails as $email) {
                try {
                    Mail::to($email)->send(new NouvelleDemandeMail($contenu));
                } catch (Throwable $e) {
                    Log::warning('E-mail de nouvelle demande non envoyé : ' . $e->getMessage(), [
                        'email'     => $email,
                        'reference' => $reference,
                    ]);
                }
            }
        };

        app()->runningInConsole() ? $envoi() : app()->terminating($envoi);
    }

    /**
     * Comptes actifs « company » et « hr » de la société, plus son responsable désigné
     * (companies.user_id) dont le company_id peut être vide ; jamais l'auteur de la demande.
     *
     * @return Collection<int, User>
     */
    private static function destinataires(int $companyId, ?int $auteurId): Collection
    {
        if ($companyId <= 0) {
            return collect();
        }

        $responsableId = Company::whereKey($companyId)->value('user_id');

        return User::where('is_active', 1)
            ->where(function ($q) use ($companyId, $responsableId) {
                $q->where(fn ($q) => $q->where('company_id', $companyId)->whereIn('type', ['company', 'hr']));
                if ($responsableId) {
                    $q->orWhere('id', $responsableId);
                }
            })
            ->when($auteurId, fn ($q) => $q->where('id', '!=', $auteurId))
            ->get(['id', 'email']);
    }

    private static function periode(?string $debut, ?string $fin): string
    {
        $date = function (?string $valeur): ?string {
            try {
                return $valeur ? Carbon::parse($valeur)->format('d/m/Y') : null;
            } catch (Throwable) {
                return null;
            }
        };
        $debut = $date($debut);
        $fin   = $date($fin);

        if ($debut && $fin && $debut !== $fin) {
            return "du {$debut} au {$fin}";
        }

        return ($debut ?? $fin) ? 'pour le ' . ($debut ?? $fin) : '';
    }
}
