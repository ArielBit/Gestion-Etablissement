<?php

namespace App\Admin\Controllers;

use App\Models\EmploisDuTempsVigile;
use App\Models\Vigile;
use App\Models\ParametresGlobaux;
use App\Models\Etablissementannee;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Layout\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class EmploiDuTempsVigileController extends AdminController
{
    protected $title = 'Emploi du Temps Vigile';

    private function getAnneeActiveId(?ParametresGlobaux $parametreGlobal): ?int
    {
        return $parametreGlobal?->anneescolaire_id;
    }

    /**
     * Seul le compte vigile (non administrateur) est restreint en lecture seule.
     */
    private function isVigileReadOnly($currentUser): bool
    {
        if (!$currentUser) {
            return true;
        }

        $isAdmin = $currentUser->isRole('administrator') || $currentUser->isAdministrator();
        if ($isAdmin) {
            return false;
        }

        return $currentUser->isRole('vigile')
            || $currentUser->isRole('vigiles')
            || $currentUser->isRole('agent_securite');
    }

    private function getDefaultCreneaux(): array
    {
        return [
            ['debut' => '07:30', 'fin' => '09:00', 'label' => '07h30 - 09h00', 'type' => 'cours'],
            ['debut' => '09:00', 'fin' => '10:30', 'label' => '09h00 - 10h30', 'type' => 'cours'],
            ['debut' => '10:30', 'fin' => '10:30', 'label' => '10h30',         'type' => 'pause_1030', 'texte' => 'PAUSE (10H30)'],
            ['debut' => '10:30', 'fin' => '12:30', 'label' => '10h30 - 12h30', 'type' => 'cours'],
            ['debut' => '12:30', 'fin' => '12:30', 'label' => '12h30',         'type' => 'pause_1230', 'texte' => 'PAUSE (12H30)'],
            ['debut' => '12:30', 'fin' => '14:30', 'label' => '12h30 - 14h30', 'type' => 'cours'],
            ['debut' => '14:30', 'fin' => '17:00', 'label' => '14h30 - 17h00', 'type' => 'cours'],
            ['debut' => '17:00', 'fin' => '17:00', 'label' => '17h00',         'type' => 'fin_cours',  'texte' => 'FIN DES COURS (17H00)'],
        ];
    }

    private function getCreneauxForVigile(?int $anneeId, ?int $vigileId): array
    {
        $creneaux = $this->getDefaultCreneaux();

        if (!$anneeId || !$vigileId) {
            return $creneaux;
        }

        $sessionKey = "edt_vigile_custom_rows_{$anneeId}_{$vigileId}";
        $customRows = session($sessionKey, []);

        foreach ($customRows as $row) {
            $debut = $row['debut'] ?? '08:00';
            $fin = $row['fin'] ?? '09:00';
            $label = $row['label'] ?? ($debut . ' - ' . $fin);
            $type = $row['type'] ?? 'cours';
            $position = (int) ($row['position'] ?? count($creneaux));

            $newCreneau = [
                'debut'  => $debut,
                'fin'    => $fin,
                'label'  => $label,
                'type'   => $type,
                'texte'  => $row['texte'] ?? null,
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

    private function formatVigileNom(?Vigile $vigile): string
    {
        if (!$vigile) {
            return '';
        }
        $nom = trim((optional($vigile->personnel)->nom ?? '') . ' ' . (optional($vigile->personnel)->prenom ?? ''));
        if ($nom !== '') {
            return $nom . (!empty($vigile->numero_badge) ? ' (' . $vigile->numero_badge . ')' : '');
        }
        return $vigile->numero_badge ?: ('Vigile #' . $vigile->id_vigile);
    }

    private function resolveVigile($currentUser, bool $isVigileAccount, $requestedVigileId = null): ?Vigile
    {
        if ($isVigileAccount) {
            return Vigile::with('personnel')
                ->where('numero_badge', $currentUser->username)
                ->orWhere('personnels_id', $currentUser->id ?? 0)
                ->orWhere('id_vigile', $currentUser->id ?? 0)
                ->first();
        }

        if ($requestedVigileId) {
            return Vigile::with('personnel')->find($requestedVigileId);
        }

        return Vigile::with('personnel')->orderBy('id_vigile')->first();
    }

    public function index(Content $content)
    {
        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

       $anneeActiveLibelle = 'Non définie';
        if ($etablissementAnneesId) {
            $anneeActive = $parametreGlobal?->etablissementAnnees;
            $anneeActiveLibelle = optional($anneeActive?->anneeScolaire)->annee_scolaire ?? 'Année active';
        }

        $currentUser = Auth::guard('admin')->user();
        $isVigileAccount = $this->isVigileReadOnly($currentUser);
        $canEditEdt = !$isVigileAccount;

        $vigilesList = $canEditEdt ? Vigile::with('personnel')->orderBy('id_vigile')->get() : collect();
        $selectedVigile = $this->resolveVigile($currentUser, $isVigileAccount, request('vigiles_id'));
        $selectedVigileId = $selectedVigile?->id_vigile;
        $vigileNomComplet = $this->formatVigileNom($selectedVigile);

        $jours = $this->getJoursSemaine();
        $creneaux = $this->getCreneauxForVigile($etablissementAnneesId, $selectedVigileId);

        $seancesParCase = [];

        if ($selectedVigileId && $etablissementAnneesId) {
            $seances = EmploisDuTempsVigile::where('etablissementannees_id', $etablissementAnneesId)
                ->where('vigiles_id', $selectedVigileId)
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

                $isTempsLibre = (($seance->type_seance ?? '') === 'Temps libre') || (($seance->secteur ?? '') === 'Temps libre');
                $secteurLabel = $isTempsLibre
                    ? 'Temps libre'
                    : ($seance->secteur ?: ($seance->titre ?: 'Secteur non précisé'));

                $seancesParCase[$creneauKey][$jourNum][] = [
                    'id'          => $seance->id_emploisvigiles,
                    'vigiles_id'  => $seance->vigiles_id,
                    'secteur'     => $secteurLabel,
                    'titre'       => $seance->titre ?? '',
                    'salle'       => $seance->salle ?? '',
                    'heure_debut' => $heureDebutStr,
                    'heure_fin'   => $heureFinStr,
                    'type_seance' => $seance->type_seance ?? 'Surveillance',
                    'statut'      => $seance->statut ?? 'Programmé',
                    'couleur'     => $seance->couleur ?: '#e6dcfa',
                ];
            }
        }

        $content->header('Emploi du Temps - Vigile');
        $content->description($vigileNomComplet ? 'Vigile : ' . $vigileNomComplet : 'Sélectionnez un vigile');

        $content->body(view('admin.emplois_du_temps.vigile_individuel', compact(
            'canEditEdt',
            'vigilesList',
            'selectedVigile',
            'selectedVigileId',
            'vigileNomComplet',
            'etablissementAnneesId',
            'anneeActiveLibelle',
            'jours',
            'creneaux',
            'seancesParCase'
        )));

        return $content;
    }

    private function matchCreneau(string $heureDebut, array $creneaux): string
    {
        foreach ($creneaux as $c) {
            if (($c['type'] ?? 'cours') !== 'cours') continue;
            if ($heureDebut >= $c['debut'] && $heureDebut < $c['fin']) {
                return $c['debut'] . '-' . $c['fin'] . (!empty($c['custom']) ? '-c' : '-d');
            }
        }
        foreach ($creneaux as $c) {
            if (($c['type'] ?? 'cours') === 'cours') {
                return $c['debut'] . '-' . $c['fin'] . (!empty($c['custom']) ? '-c' : '-d');
            }
        }
        return '07:30-09:00-d';
    }

    /**
     * Ajout d'une ligne / case horaire à la position souhaitée (interdit au compte vigile)
     */
    public function addRow(Request $request)
    {
        if ($this->isVigileReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte vigile.'
            ], 403);
        }

        $request->validate([
            'vigiles_id'  => 'required|integer',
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

        $sessionKey = "edt_vigile_custom_rows_{$etablissementAnneesId}_{$request->vigiles_id}";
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
            'message' => 'Nouvelle case horaire ajoutée.'
        ]);
    }

    /**
     * Insertion ou modification d'un secteur/horaire du vigile (interdit au compte vigile)
     */
    public function saveCell(Request $request)
    {
        if ($this->isVigileReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte vigile.'
            ], 403);
        }

        $request->validate([
            'vigiles_id'  => 'required|integer',
            'secteur'     => 'required|string|max:150',
            'jour'        => 'required|integer|min:1|max:5',
            'heure_debut' => 'required|string',
            'heure_fin'   => 'required|string',
            'salle'       => 'nullable|string|max:100',
            'titre'       => 'nullable|string|max:150',
            'type_seance' => 'nullable|string|max:100',
            'statut'      => 'nullable|in:Programmé,Annulé,reporté',
            'couleur'     => 'nullable|string|max:30',
            'id'          => 'nullable|integer',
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
                'message' => 'Les horaires ne peuvent pas dépasser 17h00.'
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

        $isTempsLibre = ($request->secteur === 'Temps libre') || (($request->type_seance ?? '') === 'Temps libre');
        $secteurVal = $isTempsLibre ? 'Temps libre' : trim($request->secteur);

        $data = [
            'etablissementannees_id' => $etablissementAnneesId,
            'vigiles_id'             => (int) $request->vigiles_id,
            'secteur'                => $secteurVal,
            'titre'                  => $isTempsLibre ? 'Temps libre' : ($request->titre ?: $secteurVal),
            'salle'                  => $request->salle ?: '-',
            'couleur'                => $request->couleur ?: ($isTempsLibre ? '#f1f0f5' : '#e6dcfa'),
            'type_seance'            => $isTempsLibre ? 'Temps libre' : ($request->type_seance ?: 'Surveillance'),
            'date_debut'             => $dateDebut,
            'date_fin'               => $dateFin,
            'statut'                 => $request->statut ?: 'Programmé',
            'updated_by'             => Auth::guard('admin')->id() ?? Auth::id(),
        ];

        if ($request->filled('id')) {
            $emploi = EmploisDuTempsVigile::where('id_emploisvigiles', $request->id)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->firstOrFail();
            $emploi->update($data);
            $message = 'Créneau de surveillance modifié avec succès.';
        } else {
            $data['created_by'] = Auth::guard('admin')->id() ?? Auth::id();
            $emploi = EmploisDuTempsVigile::create($data);
            $message = 'Créneau de surveillance ajouté avec succès.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'id'      => $emploi->id_emploisvigiles,
        ]);
    }

    /**
     * Suppression d'un créneau de vigile (interdit au compte vigile)
     */
    public function deleteCell(Request $request, $id)
    {
        if ($this->isVigileReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte vigile.'
            ], 403);
        }

        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

        $emploi = EmploisDuTempsVigile::where('id_emploisvigiles', $id)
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