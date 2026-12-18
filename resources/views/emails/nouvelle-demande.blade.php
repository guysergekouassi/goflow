<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"></head>
<body style="margin:0; padding:24px; background:#f5f5f9; font-family: Arial, sans-serif; color:#2f3349;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:8px; padding:24px;">
        <h2 style="margin:0 0 4px; color:#253e87;">{{ $demande['titre'] }}</h2>
        @if(!empty($demande['societe']))
            <p style="margin:0 0 16px; color:#8592a3;">{{ $demande['societe'] }}</p>
        @endif

        <p style="margin:0 0 16px;">{{ $demande['message'] }}</p>

        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="padding:6px 0; color:#8592a3; width:35%;">Salarié</td>
                <td style="padding:6px 0;"><strong>{{ $demande['salarie'] }}</strong></td>
            </tr>
            <tr>
                <td style="padding:6px 0; color:#8592a3;">Type de demande</td>
                <td style="padding:6px 0;"><strong>{{ $demande['type'] }}</strong></td>
            </tr>
            @if(!empty($demande['periode']))
                <tr>
                    <td style="padding:6px 0; color:#8592a3;">Période</td>
                    <td style="padding:6px 0;"><strong>{{ $demande['periode'] }}</strong></td>
                </tr>
            @endif
            @if(!empty($demande['motif']))
                <tr>
                    <td style="padding:6px 0; color:#8592a3; vertical-align:top;">Motif</td>
                    <td style="padding:6px 0;">{{ $demande['motif'] }}</td>
                </tr>
            @endif
        </table>

        <p style="margin:24px 0 0;">
            <a href="{{ $demande['url'] }}"
               style="display:inline-block; padding:10px 20px; background:#253e87; color:#ffffff; text-decoration:none; border-radius:6px;">
                Voir et traiter la demande
            </a>
        </p>
        <p style="margin:24px 0 0; font-size:12px; color:#8592a3;">
            Message envoyé automatiquement par GP Flow à chaque nouvelle demande d'un salarié.
        </p>
    </div>
</body>
</html>
