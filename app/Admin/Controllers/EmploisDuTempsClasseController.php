<?php

namespace App\Admin\Controllers;

use App\Models\EmploisDuTempsClasse;
use App\Models\Classe;
use App\Models\Educateur;
use App\Models\EducateursScolaritesniveaux;
use Encore\Admin\Grid;
use App\Models\Affectation;
use App\Models\ParametresGlobaux;
use App\Models\Etablissementannee;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Layout\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class EmploisDuTempsClasseController extends AdminController
{
    protected $title = 'Emplois du Temps par Classe';

  private function isReadOnlyEdtRole($currentUser): bool
    {
        if (!$currentUser) {
            return true;
        }

        $isAdmin = $currentUser->isRole('administrator') || $currentUser->isAdministrator();
        if ($isAdmin) {
            return false;
        }

        return $currentUser->isRole('educateur')
            || $currentUser->isRole('professeur');
            
    }

    private function getAnneeActiveId(?ParametresGlobaux $parametreGlobal): ?int
    {
        return $parametreGlobal?->anneescolaire_id;
    }

    /**
     * Créneaux par défaut incluant les séparateurs de pause (10h30, 12h30) et fin des cours (17h00).
     */
    private function getDefaultCreneaux(): array
    {
        return [
            ['debut' => '07:30', 'fin' => '08:30', 'label' => '07h30 - 08:30', 'type' => 'cours'],
            ['debut' => '09:30', 'fin' => '10:10', 'label' => '09h30 - 10h10', 'type' => 'cours'],
            ['debut' => '', 'fin' => '', 'label' => '',         'type' => 'pause_1030', 'texte' => 'PAUSE (10H30)'],
            ['debut' => '10:30', 'fin' => '11:30', 'label' => '10h30 - 11h30', 'type' => 'cours'],
            ['debut' => '12:30', 'fin' => '12:30', 'label' => '',         'type' => 'pause_1230', 'texte' => 'PAUSE (12H30)'],
            ['debut' => '12:30', 'fin' => '13:30', 'label' => '12h30 - 13h30', 'type' => 'cours'],
            ['debut' => '16:30', 'fin' => '17:00', 'label' => '16h30 - 17h00', 'type' => 'cours'],
            ['debut' => '', 'fin' => '', 'label' => '',         'type' => 'fin_cours',  'texte' => 'FIN DES COURS (17H00)'],
        ];
    }


    private function getCreneauxForClasse(?int $anneeId, ?int $classeId): array
    {
        $creneaux = $this->getDefaultCreneaux();

        if (!$anneeId || !$classeId) {
            return $creneaux;
        }

        $sessionKey = "edt_custom_rows_{$anneeId}_{$classeId}";
        $customRows = session($sessionKey, []);

        foreach ($customRows as $row) {
            $debut = $row['debut'] ?? '08:00';
            $fin = $row['fin'] ?? '09:00';
            $label = $row['label'] ?? ($debut . ' - ' . $fin);
            $type = $row['type'] ?? 'cours';
            $position = (int) ($row['position'] ?? count($creneaux));

            $newCreneau = [
                'debut' => $debut,
                'fin'   => $fin,
                'label' => $label,
                'type'  => $type,
                'texte' => $row['texte'] ?? null,
                'custom' => true,
            ];

            $position = max(0, min($position, count($creneaux)));
            array_splice($creneaux, $position, 0, [$newCreneau]);
        }

        return $creneaux;
    }

    private function getJoursSemaine(): array
    {
        return [
            1 => 'LUNDI',
            2 => 'MARDI',
            3 => 'MERCREDI',
            4 => 'JEUDI',
            5 => 'VENDREDI',
        ];
    }

    public function index(Content $content)
    {
        $selectedClassId = request('classes_id');
        
        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

         $anneeActiveLibelle = 'Non définie';
        if ($etablissementAnneesId) {
            $anneeActive = $parametreGlobal?->etablissementAnnees;
            $anneeActiveLibelle = optional($anneeActive?->anneeScolaire)->annee_scolaire ?? 'Année active';
        }

        $currentUser = Auth::guard('admin')->user();
        $isAdmin = $currentUser && ($currentUser->isRole('administrator') || $currentUser->isAdministrator());
        $classesIdsAutorisees = [];

        if (!$isAdmin && $currentUser) {
            $educateur = \App\Models\Educateur::where('matricule', $currentUser->username)
                ->orWhere('id_educateurs', $currentUser->id ?? 0)
                ->first();

            if ($educateur && $etablissementAnneesId) {
                $niveauxIds = \App\Models\EducateursScolaritesniveaux::where('educateurs_id', $educateur->id_educateurs)
                    ->where('etablissementannees_id', $etablissementAnneesId)
                    ->pluck('scolarites_niveaux_id');

                if ($niveauxIds->isNotEmpty()) {
                    $classesIdsAutorisees = Classe::whereIn('scolarites_niveaux_id', $niveauxIds)
                        ->pluck('id_classes')
                        ->toArray();
                }
            }
        }

        if ($selectedClassId && !$isAdmin && !in_array((int) $selectedClassId, $classesIdsAutorisees)) {
            abort(403, 'Vous n\'avez pas accès à cette classe.');
        }

        $classesQuery = Classe::orderBy('nom_classe');
        if (!$isAdmin) {
            $classesQuery->whereIn('id_classes', $classesIdsAutorisees);
        }
        $classes = $classesQuery->get();
        $canEditEdt = !$this->isReadOnlyEdtRole($currentUser);

        $selectedClasse = $selectedClassId ? Classe::find($selectedClassId) : null;

        $jours = $this->getJoursSemaine();
        $creneaux = $this->getCreneauxForClasse($etablissementAnneesId, $selectedClassId ? (int) $selectedClassId : null);

        $affectations = collect();
        $seancesParCase = [];

        if ($selectedClassId && $etablissementAnneesId) {
            $affectations = Affectation::with(['matieres', 'professeurs.personnel'])
                ->where('classes_id', $selectedClassId)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->get();

            $seances = EmploisDuTempsClasse::where('etablissementannees_id', $etablissementAnneesId)
                ->where('classes', $selectedClassId)
                ->orderBy('date_debut')
                ->get();

            foreach ($seances as $seance) {
                if (!$seance->date_debut) continue;
                $dtDebut = Carbon::parse($seance->date_debut);
                $dtFin = $seance->date_fin ? Carbon::parse($seance->date_fin) : $dtDebut->copy()->addHour();

                $jourNum = (int) $dtDebut->dayOfWeekIso;
                if ($jourNum < 1 || $jourNum > 5) continue;

                $heureDebutStr = $dtDebut->format('H:i');
                $heureFinStr = $dtFin->format('H:i');

                $creneauKey = $this->matchCreneau($heureDebutStr, $creneaux);

                $isTempsLibre = (($seance->type_seance ?? '') === 'Temps libre') || (($seance->titre ?? '') === 'Temps libre');
                $affectation = $seance->matieres()->with(['matieres', 'professeurs.personnel'])->first();
                $personnel = optional(optional($affectation)->professeurs)->personnel;

                $matiereNom = $isTempsLibre
                    ? 'Temps libre'
                    : (optional($affectation?->matieres)->nom_matiere ?? ($seance->titre ?: 'Matière'));

                if ($isTempsLibre) {
                    $profNom = 'Aucun cours prévu';
                } else {
                    $nomComplet = trim(($personnel->nom ?? '') . ' ' . ($personnel->prenom ?? ''));
                    $profNom = $nomComplet !== '' ? $nomComplet : 'Professeur non assigné';
                }

                $seancesParCase[$creneauKey][$jourNum][] = [
                    'id'             => $seance->id_emploisdclass,
                    'affectation_id' => $isTempsLibre ? 'temps_libre' : $seance->matieres,
                    'matiere'        => $matiereNom,
                    'professeur'     => $profNom,
                    'heure_debut'    => $heureDebutStr,
                    'heure_fin'      => $heureFinStr,
                    'salle'          => $seance->salle ?? '',
                    'type_seance'    => $seance->type_seance ?? 'Cours',
                    'statut'         => $seance->statut ?? 'Programmé',
                    'couleur'        => $seance->couleur ?: '#e6dcfa',
                ];
            }
        }

        $content->header('Emploi du Temps par Classe');
        $content->description($selectedClasse ? 'Classe : ' . $selectedClasse->nom_classe : 'Sélectionnez une classe');

        $content->body(view('admin.emplois_du_temps.tableau', compact(
            'classes',
            'selectedClassId',
            'selectedClasse',
            'etablissementAnneesId',
            'anneeActiveLibelle',
            'jours',
            'creneaux',
            'affectations',
            'seancesParCase',
            'canEditEdt'
        )));

        return $content;
    }

    private function matchCreneau(string $heureDebut, array $creneaux): string
    {
        foreach ($creneaux as $c) {
            if (($c['type'] ?? 'cours') !== 'cours') continue;
            if ($heureDebut >= $c['debut'] && $heureDebut < $c['fin']) {
                return $c['debut'] . '-' . $c['fin'] . '-' . ($c['custom'] ?? 0 ? 'c' : 'd');
            }
        }
        foreach ($creneaux as $c) {
            if (($c['type'] ?? 'cours') === 'cours') {
                return $c['debut'] . '-' . $c['fin'] . '-' . ($c['custom'] ?? 0 ? 'c' : 'd');
            }
        }
        return '07:30-09:00-d';
    }

    /**
     * Ajoute une ligne / case horaire supplémentaire à la position choisie
     */
    public function addRow(Request $request)
    {
        if ($this->isReadOnlyEdtRole(Auth::guard('admin')->user())) {
    return response()->json([
        'success' => false,
        'message' => 'Action non autorisée : consultation seule pour votre compte.'
    ], 403);
}
        $request->validate([
            'classes_id'  => 'required|integer',
            'heure_debut' => 'required|string',
            'heure_fin'   => 'required|string',
            'position'    => 'required|integer|min:0',
            'type'        => 'nullable|in:cours,pause_1030,pause_1230,fin_cours',
        ]);

        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

        if (!$etablissementAnneesId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune année scolaire active définie.'
            ], 422);
        }

        if ($request->heure_fin > '17:00') {
            return response()->json([
                'success' => false,
                'message' => 'Les horaires ne peuvent pas dépasser 17h00.'
            ], 422);
        }

        $type = $request->type ?: 'cours';
        $texte = match ($type) {
            'pause_1030' => 'PAUSE (' . str_replace(':', 'H', $request->heure_debut) . ')',
            'pause_1230' => 'PAUSE (' . str_replace(':', 'H', $request->heure_debut) . ')',
            'fin_cours'  => 'FIN DES COURS (' . str_replace(':', 'H', $request->heure_fin) . ')',
            default      => null,
        };

        $sessionKey = "edt_custom_rows_{$etablissementAnneesId}_{$request->classes_id}";
        $rows = session($sessionKey, []);
        $rows[] = [
            'debut'    => $request->heure_debut,
            'fin'      => $request->heure_fin,
            'label'    => $request->heure_debut . ' - ' . $request->heure_fin,
            'type'     => $type,
            'texte'    => $texte,
            'position' => (int) $request->position,
        ];
        session([$sessionKey => $rows]);

        return response()->json([
            'success' => true,
            'message' => 'Nouvelle case horaire ajoutée à la position choisie.'
        ]);
    }

    /**
     * Insertion ou modification d'un créneau via clic sur une case du tableau
     */
    public function saveCell(Request $request)
    {
        if ($this->isReadOnlyEdtRole(Auth::guard('admin')->user())) {
    return response()->json([
        'success' => false,
        'message' => 'Action non autorisée : consultation seule pour votre compte.'
    ], 403);
}
        $request->validate([
            'classes_id'     => 'required|integer',
            'affectation_id' => 'required|string',
            'jour'           => 'required|integer|min:1|max:5',
            'heure_debut'    => 'required|string',
            'heure_fin'      => 'required|string',
            'salle'          => 'nullable|string|max:100',
            'type_seance'    => 'nullable|string|max:100',
            'statut'         => 'nullable|in:Programmé,Annulé,reporté',
            'couleur'        => 'nullable|string|max:30',
            'id'             => 'nullable|integer',
        ]);

        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

        if (!$etablissementAnneesId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune année scolaire active définie dans les paramètres globaux.'
            ], 422);
        }

        if ($request->heure_fin > '17:00') {
            return response()->json([
                'success' => false,
                'message' => 'Les cours s\'arrêtent à 17h00 maximum.'
            ], 422);
        }

        $monday = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $targetDate = $monday->copy()->addDays((int) $request->jour - 1)->format('Y-m-d');

        $dateDebut = Carbon::parse($targetDate . ' ' . $request->heure_debut . ':00');
        $dateFin = Carbon::parse($targetDate . ' ' . $request->heure_fin . ':00');

        if ($dateFin->lessThanOrEqualTo($dateDebut)) {
            return response()->json([
                'success' => false,
                'message' => 'L\'heure de fin doit être supérieure à l\'heure de début.'
            ], 422);
        }

        $isTempsLibre = ($request->affectation_id === 'temps_libre');

        if ($isTempsLibre) {
            // Utilise la première affectation de la classe comme support technique si requise par la FK, ou null
            $fallbackAffectation = Affectation::where('classes_id', $request->classes_id)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->first();
            $affId = $fallbackAffectation?->id_affectations ?? 0;
            $titre = 'Temps libre';
            $salle = $request->salle ?: '-';
        } else {
            $affId = (int) $request->affectation_id;
            $affectation = Affectation::with('matieres')->find($affId);
            $titre = optional($affectation?->matieres)->nom_matiere ?? 'Matière';
            $salle = $request->salle ?: 'Salle principale';
        }

        $statut = $request->statut ?: 'Programmé';

        $data = [
            'etablissementannees_id' => $etablissementAnneesId,
            'classes'                => (int) $request->classes_id,
            'matieres'               => $affId,
            'professeurs'            => $affId,
            'titre'                  => $titre,
            'salle'                  => $salle,
            'couleur'                => $request->couleur ?: ($isTempsLibre ? '#f0f0f0' : '#e6dcfa'),
            'type_seance'            => $isTempsLibre ? 'Temps libre' : ($request->type_seance ?: 'Cours'),
            'date_debut'             => $dateDebut,
            'date_fin'               => $dateFin,
            'statut'                 => $statut,
            'updated_by'             => Auth::guard('admin')->id() ?? Auth::id(),
        ];

        if ($request->filled('id')) {
            $emploi = EmploisDuTempsClasse::where('id_emploisdclass', $request->id)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->firstOrFail();
            $emploi->update($data);
            $message = 'Créneau modifié avec succès.';
        } else {
            $data['created_by'] = Auth::guard('admin')->id() ?? Auth::id();
            $emploi = EmploisDuTempsClasse::create($data);
            $message = 'Créneau ajouté avec succès.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'id'      => $emploi->id_emploisdclass,
        ]);
    }

    /**
     * Suppression d'un créneau depuis la modale de la case
     */
    public function deleteCell(Request $request, $id)
    {
        if ($this->isReadOnlyEdtRole(Auth::guard('admin')->user())) {
    return response()->json([
        'success' => false,
        'message' => 'Action non autorisée : consultation seule pour votre compte.'
    ], 403);
}
        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

        $emploi = EmploisDuTempsClasse::where('id_emploisdclass', $id)
            ->when($etablissementAnneesId, function ($q) use ($etablissementAnneesId) {
                $q->where('etablissementannees_id', $etablissementAnneesId);
            })
            ->firstOrFail();

        $emploi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Créneau supprimé avec succès.',
        ]);
    }
}