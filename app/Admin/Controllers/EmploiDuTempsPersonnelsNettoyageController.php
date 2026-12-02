<?php

namespace App\Admin\Controllers;

use App\Models\EmploisDuTempsNettoyage;
use App\Models\PersonnelsNettoyage;
use App\Models\ParametresGlobaux;
use App\Models\Etablissementannee;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Layout\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class EmploiDuTempsPersonnelsNettoyageController extends AdminController
{
    protected $title = 'Programme Global - Personnels de Nettoyage';

    private function getAnneeActiveId(?ParametresGlobaux $parametreGlobal): ?int
    {
        return  $parametreGlobal?->anneescolaire_id;
    }

    /**
     * Seul le compte personnel de nettoyage (non administrateur) est restreint en lecture seule.
     */
    private function isNettoyageReadOnly($currentUser): bool
    {
        if (!$currentUser) {
            return true;
        }

        $isAdmin = $currentUser->isRole('administrator') || $currentUser->isAdministrator();
        if ($isAdmin) {
            return false;
        }

        return $currentUser->isRole('personnelsNettoyage')
            || $currentUser->isRole('personnel_nettoyage')
            || $currentUser->isRole('personnels_nettoyage')
            || $currentUser->isRole('agent_nettoyage');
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

    private function getCreneauxGlobal(?int $anneeId): array
    {
        $creneaux = $this->getDefaultCreneaux();

        if (!$anneeId) {
            return $creneaux;
        }

        $sessionKey = "edt_nettoyage_global_custom_rows_{$anneeId}";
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

    private function formatNettoyageNom(?PersonnelsNettoyage $agent): string
    {
        if (!$agent) {
            return 'Agent inconnu';
        }
        $nom = trim((optional($agent->personnel)->nom ?? '') . ' ' . (optional($agent->personnel)->prenom ?? ''));
        if ($nom !== '') {
            return $nom . (!empty($agent->numero_badge) ? ' [' . $agent->numero_badge . ']' : '');
        }
        return $agent->numero_badge ?: ('Agent #' . $agent->id_nettoyage);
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
        $isNettoyageAccount = $this->isNettoyageReadOnly($currentUser);
        $canEditEdt = !$isNettoyageAccount;

        $agentsList = PersonnelsNettoyage::with('personnel')->orderBy('id_nettoyage')->get();
        $filterAgentId = request('personnels_nettoyage_id');
        $filterBatiment = request('batiment');
        $filterSecteur = request('secteur');

        $jours = $this->getJoursSemaine();
        $creneaux = $this->getCreneauxGlobal($etablissementAnneesId);

        $seancesParCase = [];
        $batimentsDisponibles = [];
        $secteursDisponibles = [];

        if ($etablissementAnneesId) {
            $batimentsDisponibles = EmploisDuTempsNettoyage::where('etablissementannees_id', $etablissementAnneesId)
                ->whereNotNull('batiment')
                ->where('batiment', '!=', '')
                ->where('batiment', '!=', '-')
                ->distinct()
                ->pluck('batiment')
                ->sort()
                ->values()
                ->toArray();

            $secteursDisponibles = EmploisDuTempsNettoyage::where('etablissementannees_id', $etablissementAnneesId)
                ->whereNotNull('secteur')
                ->where('secteur', '!=', '')
                ->where('secteur', '!=', 'Temps libre')
                ->distinct()
                ->pluck('secteur')
                ->sort()
                ->values()
                ->toArray();

            $query = EmploisDuTempsNettoyage::with('personnelsNettoyage.personnel')
                ->where('etablissementannees_id', $etablissementAnneesId);

            if ($filterAgentId) {
                $query->where('personnels_nettoyage_id', $filterAgentId);
            }
            if ($filterBatiment) {
                $query->where('batiment', $filterBatiment);
            }
            if ($filterSecteur) {
                $query->where('secteur', $filterSecteur);
            }

            $seances = $query->orderBy('date_debut')->get();

            foreach ($seances as $seance) {
                if (!$seance->date_debut) continue;
                $dtDebut = Carbon::parse($seance->date_debut);
                $dtFin = $seance->date_fin ? Carbon::parse($seance->date_fin) : $dtDebut->copy()->addHour();

                $jourNum = (int) $dtDebut->dayOfWeekIso;
                if ($jourNum < 1 || $jourNum > 5) continue;

                $heureDebutStr = $dtDebut->format('H:i');
                $heureFinStr = $dtFin->format('H:i');

                $creneauKey = $this->matchCreneau($heureDebutStr, $creneaux);

                $isTempsLibre = (($seance->titre ?? '') === 'Temps libre') || (($seance->secteur ?? '') === 'Temps libre');
                $agentNom = $this->formatNettoyageNom($seance->personnelsNettoyage);
                $secteurLabel = $isTempsLibre ? 'Temps libre' : ($seance->secteur ?: 'Secteur non précisé');
                $batimentLabel = $isTempsLibre ? '' : ($seance->batiment ?: 'Bâtiment non précisé');

                $seancesParCase[$creneauKey][$jourNum][] = [
                    'id'                      => $seance->id_emploisnettoy,
                    'personnels_nettoyage_id' => $seance->personnels_nettoyage_id,
                    'agent_nom'               => $agentNom,
                    'secteur'                 => $secteurLabel,
                    'batiment'                => $batimentLabel,
                    'heure_service'           => $heureDebutStr . ' - ' . $heureFinStr,
                    'heure_debut'             => $heureDebutStr,
                    'heure_fin'               => $heureFinStr,
                    'statut'                  => $seance->statut ?? 'Programmé',
                    'couleur'                 => $seance->couleur ?: '#e6dcfa',
                ];
            }
        }

        $content->header('Programme de Tous les Personnels de Nettoyage');
        $content->description('Bâtiments, secteurs (classes) et heures de service — Année : ' . $anneeActiveLibelle);

        $content->body(view('admin.emplois_du_temps.nettoyage_tous', compact(
            'canEditEdt',
            'agentsList',
            'filterAgentId',
            'filterBatiment',
            'filterSecteur',
            'batimentsDisponibles',
            'secteursDisponibles',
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

    public function addRow(Request $request)
    {
        if ($this->isNettoyageReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte personnel de nettoyage.'
            ], 403);
        }

        $request->validate([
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

        $sessionKey = "edt_nettoyage_global_custom_rows_{$etablissementAnneesId}";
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
            'message' => 'Nouvelle ligne horaire ajoutée.'
        ]);
    }

    public function saveCell(Request $request)
    {
        if ($this->isNettoyageReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte personnel de nettoyage.'
            ], 403);
        }

        $request->validate([
            'personnels_nettoyage_id' => 'required|integer',
            'secteur'                 => 'required|string|max:150',
            'batiment'                => 'nullable|string|max:150',
            'jour'                    => 'required|integer|min:1|max:5',
            'heure_debut'             => 'required|string',
            'heure_fin'               => 'required|string',
            'statut'                  => 'nullable|in:Programmé,Annulé,reporté',
            'couleur'                 => 'nullable|string|max:30',
            'id'                      => 'nullable|integer',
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

        $isTempsLibre = ($request->secteur === 'Temps libre');
        $secteurVal = $isTempsLibre ? 'Temps libre' : trim($request->secteur);
        $batimentVal = $isTempsLibre ? '-' : (trim($request->batiment ?? '') ?: 'Bâtiment principal');

        $data = [
            'etablissementannees_id' => $etablissementAnneesId,
            'personnels_nettoyage_id' => (int) $request->personnels_nettoyage_id,
            'secteur'                 => $secteurVal,
            'batiment'                => $batimentVal,
            'titre'                   => $isTempsLibre ? 'Temps libre' : ($secteurVal . ' (' . $batimentVal . ')'),
            'couleur'                 => $request->couleur ?: ($isTempsLibre ? '#f1f0f5' : '#e6dcfa'),
            'date_debut'              => $dateDebut,
            'date_fin'                => $dateFin,
            'statut'                  => $request->statut ?: 'Programmé',
            'updated_by'              => Auth::guard('admin')->id() ?? Auth::id(),
        ];

        if ($request->filled('id')) {
            $emploi = EmploisDuTempsNettoyage::where('id_emploisnettoy', $request->id)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->firstOrFail();
            $emploi->update($data);
            $message = 'Affectation de nettoyage modifiée avec succès.';
        } else {
            $data['created_by'] = Auth::guard('admin')->id() ?? Auth::id();
            $emploi = EmploisDuTempsNettoyage::create($data);
            $message = 'Affectation de nettoyage ajoutée avec succès.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'id'      => $emploi->id_emploisnettoy,
        ]);
    }

    public function deleteCell(Request $request, $id)
    {
        if ($this->isNettoyageReadOnly(Auth::guard('admin')->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée : consultation seule pour le compte personnel de nettoyage.'
            ], 403);
        }

        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $this->getAnneeActiveId($parametreGlobal);

        $emploi = EmploisDuTempsNettoyage::where('id_emploisnettoy', $id)
            ->when($etablissementAnneesId, function ($q) use ($etablissementAnneesId) {
                $q->where('etablissementannees_id', $etablissementAnneesId);
            })
            ->firstOrFail();

        $emploi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Affectation supprimée avec succès.',
        ]);
    }
}