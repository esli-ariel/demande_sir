<?php

namespace App\Http\Controllers;

use App\Models\DemandePieceJointe;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DemandePieceJointeController extends Controller
{
    public function show(DemandePieceJointe $piece)
    {
        \Illuminate\Support\Facades\Gate::authorize('view', $piece->demande);
        abort_unless(Storage::disk('local')->exists($piece->chemin_fichier), 404);

        return Storage::disk('local')->response($piece->chemin_fichier, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(DemandePieceJointe $piece)
    {
        // Vérifie si l’utilisateur est autorisé à supprimer
        if (Auth::id() !== $piece->uploaded_by && !Auth::user()->hasRole('admin')) {
            abort(403, 'Action non autorisée.');
        }

        \Illuminate\Support\Facades\Gate::authorize('update', $piece->demande);

        // Supprimer le fichier physique
        Storage::disk('local')->delete($piece->chemin_fichier);

        // Supprimer l’enregistrement en BD
        $piece->delete();

        return back()->with('success', '📁 Pièce jointe supprimée avec succès.');
    }
}
