<?php

namespace App\Admin\Controllers;

use App\Models\SuiviDisciplinaire;
use App\Models\Educateur;
use App\Models\EducateursScolaritesniveaux;
use App\Models\Classe;
use App\Models\Classeapprenant;
use App\Models\ParametresGlobaux;
use App\Models\Etablissementannee;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Grid;
use Encore\Admin\Show;
use Encore\Admin\Form;
use Encore\Admin\Layout\Content;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class SuiviDisciplinaireController extends AdminController
{
    protected $title = 'Suivi Disciplinaire';

    public function show($id, $content = null)
    {
        return redirect(admin_url('suivi-disciplinaires'));
    }

    public function detail($id, $content = null)
    {
        return redirect(admin_url('suivi-disciplinaires'));
    }

    protected function grid()
    {
        $grid = new Grid(new SuiviDisciplinaire());

        // 1. Récupération de l'année scolaire active globale
        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId = $parametreGlobal?->anneescolaire_id;
        
        $anneeActiveLibelle = 'Non définie';
        if ($etablissementAnneesId) {
            $anneeActive = $parametreGlobal?->etablissementAnnees;
            $anneeActiveLibelle = optional($anneeActive?->anneeScolaire)->annee_scolaire ?? 'Année active';
        }

        $currentUser = Auth::guard('admin')->user();
        $isAdmin = $currentUser && ($currentUser->isRole('administrator') || $currentUser->isAdministrator());
        $classesIdsAutorisees = [];

        // 2. Filtrage selon le profil (Admin vs Éducateur)
        if (!$isAdmin && $currentUser) {
            $educateur = Educateur::where('matricule', $currentUser->username)
                ->orWhere('id_educateurs', $currentUser->id ?? 0)
                ->first();

            if ($educateur && $etablissementAnneesId) {
                $niveauxIds = EducateursScolaritesniveaux::where('educateurs_id', $educateur->id_educateurs)
                    ->where('etablissementannees_id', $etablissementAnneesId)
                    ->pluck('scolarites_niveaux_id');

                if ($niveauxIds->isNotEmpty()) {
                    $classesIdsAutorisees = Classe::whereIn('scolarites_niveaux_id', $niveauxIds)
                        ->pluck('id_classes')
                        ->toArray();
                }
            }

            if (empty($classesIdsAutorisees)) {
                $grid->model()->whereRaw('1 = 0');
            } else {
                $grid->model()->whereIn('apprenants_id', function($query) use ($classesIdsAutorisees, $etablissementAnneesId) {
                    $query->select('apprenants_id')
                          ->from('classeapprenants')
                          ->whereIn('classes_id', $classesIdsAutorisees);
                    if ($etablissementAnneesId) {
                        $query->where('etablissementannees_id', $etablissementAnneesId);
                    }
                });
            }
        }

        // 3. Traitement du filtre par classe sélectionnée
        $selectedClassId = request('classes_id');
        if ($selectedClassId) {
            if (!$isAdmin && !in_array($selectedClassId, $classesIdsAutorisees)) {
                abort(403, 'Vous n\'avez pas accès à cette classe.');
            }

            $grid->model()->whereIn('apprenants_id', function($query) use ($selectedClassId, $etablissementAnneesId) {
                $query->select('apprenants_id')
                      ->from('classeapprenants')
                      ->where('classes_id', $selectedClassId);
                if ($etablissementAnneesId) {
                    $query->where('etablissementannees_id', $etablissementAnneesId);
                }
            });
        } elseif (!$isAdmin && empty($classesIdsAutorisees)) {
            $grid->model()->whereRaw('1 = 0');
        }

        // 4. Barre d'outils
        $grid->tools(function (Grid\Tools $tools) use ($isAdmin, $selectedClassId, $etablissementAnneesId, $anneeActiveLibelle, $classesIdsAutorisees) {
            $baseUrl = request()->url();

            $html = '<div style="margin-bottom: 20px; background: #ffffff; padding: 15px; border-radius: 5px; border: 1px solid #e3e3e3; box-shadow: 0 1px 1px rgba(0,0,0,.05);">';
            
            $html .= '<div style="margin-bottom: 12px;">';
            $html .= '<span class="label label-success" style="font-size: 13px; padding: 7px 12px; display: inline-block;">';
            $html .= '<i class="fa fa-calendar"></i> Année Scolaire Active : <strong>' . htmlspecialchars($anneeActiveLibelle, ENT_QUOTES, 'UTF-8') . '</strong>';
            $html .= '</span>';
            $html .= '</div>';

            if (!$isAdmin && empty($classesIdsAutorisees)) {
                $html .= '<div class="alert alert-warning" style="margin-top: 10px;"><i class="fa fa-exclamation-triangle"></i> Aucune classe ni niveau ne vous a été attribué pour l\'année scolaire active.</div>';
                $html .= '</div>';
                $tools->append($html);
                return;
            }

            $classesQuery = Classe::query();
            if (!$isAdmin) {
                $classesQuery->whereIn('id_classes', $classesIdsAutorisees);
            }
            $classes = $classesQuery->get();

            $html .= '<div class="btn-group" style="display: flex; gap: 5px; flex-wrap: wrap; align-items: center; margin-bottom: 15px;">';
            $activeAll = empty($selectedClassId) ? 'btn-primary' : 'btn-default';
            $labelTous = $isAdmin ? 'Toutes les classes' : 'Toutes mes classes';
            $html .= "<a href='{$baseUrl}' class='btn btn-sm {$activeAll}'>{$labelTous}</a>";

            foreach ($classes as $cls) {
                $count = Classeapprenant::where('classes_id', $cls->id_classes)
                    ->when($etablissementAnneesId, function($q) use ($etablissementAnneesId) {
                        $q->where('etablissementannees_id', $etablissementAnneesId);
                    })->count();

                $active = ($selectedClassId == $cls->id_classes) ? 'btn-primary' : 'btn-default';
                $url = $baseUrl . '?classes_id=' . $cls->id_classes;

                $html .= "<a href='{$url}' class='btn btn-sm {$active}'>{$cls->nom_classe} <span class='badge bg-gray'>{$count}</span></a>";
            }
            $html .= '</div>';

            if ($selectedClassId) {
                $sanctionUrl = admin_url('suivi-disciplinaires/saisie-globale?classes_id=' . $selectedClassId);
                $html .= "<div><a href='{$sanctionUrl}' class='btn btn-sm btn-danger' data-pjax='0'><i class='fa fa-gavel'></i> Sanctionner un apprenant</a></div>";
            } else {
                $html .= '<div><span class="text-muted" style="font-style: italic;"><i class="fa fa-info-circle"></i> Veuillez sélectionner une classe ci-dessus pour pouvoir activer le bouton de sanction.</span></div>';
            }

            $html .= '</div>';
            $tools->append($html);
        });

        $grid->disableFilter();
        $grid->disableCreateButton();
        
        // On active les actions pour permettre l'édition et la suppression
        $grid->actions(function ($actions) {
            $actions->disableView(); // Désactiver le bouton voir si non nécessaire
        });

        // 5. Colonnes de la grille
        $grid->column('id_suivi', __('N°'));
        
        $grid->column('apprenant', __('Apprenant'))->display(function () {
         $apprenant = optional($this->apprenant);
            return '<strong>' . ($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '') . '</strong><br><code style="font-size: 11px;">Mat: ' . ($apprenant->matricule ?? 'N/A') . '</code>';
        });

        $grid->column('description', __('Description de la faute'))->display(function($value) {
            return "<div style='max-width: 250px; white-space: pre-wrap;'>{$value}</div>";
        });

        $grid->column('niveau', __('Niveau de Sanction'))->display(function($value) {
            $colors = [1 => 'info', 2 => 'warning', 3 => 'danger', 4 => 'danger'];
            $col = $colors[$value] ?? 'default';
            return "<span class='label label-{$col}' style='font-size: 12px;'>Niveau {$value}</span>";
        });

        $grid->column('sanction', __('Sanction Appliquée'))->display(function($value) {
            return "<div style='max-width: 250px; white-space: pre-wrap; font-weight: bold; color: #c0392b;'>{$value}</div>";
        });

        $grid->column('created_at', __('Date'))->display(function($value) {
            return $value ? \Carbon\Carbon::parse($value)->format('d/m/Y H:i') : '-';
        });

        return $grid;
    }

    /**
     * Make a form builder pour l'édition d'une sanction.
     */
    protected function form()
    {
        $form = new Form(new SuiviDisciplinaire());

        $form->display('id_suivi', __('ID'));
        
        // Affichage de l'apprenant en lecture seule dans le formulaire de modification
        $form->display('apprenant.nom', __('Nom de l\'apprenant'))->with(function ($value) {
            return $this->apprenant?->nom . ' ' . $this->apprenant?->prenom;
        });

        $form->select('niveau', __('Niveau de Sanction'))->options([
            1 => 'Niveau 1 (Avertissement)',
            2 => 'Niveau 2 (Convocation des parents de l\'apprenant)',
            3 => 'Niveau 3 (Suspention de l\'apprenant)',
            4 => 'Niveau 4 (Conseil de discipline)',
        ])->required();

        $form->textarea('description', __('Description de la faute'))->rows(3)->required();
        $form->textarea('sanction', __('Sanction Appliquée'))->rows(3)->required();

        $form->hidden('updated_by')->default(Auth::id());

        $form->tools(function (Form\Tools $tools) {
            $tools->disableView();
        });

        return $form;
    }

    /**
     * Affiche la page de saisie globale des sanctions pour une classe
     */
    public function saisieGlobale(Request $request, Content $content)
    {
        $currentUser = Auth::guard('admin')->user();
        $isAdmin = $currentUser && ($currentUser->isRole('administrator') || $currentUser->isAdministrator());
        $selectedClassId = $request->get('classes_id');

        if (!$selectedClassId) {
            admin_toastr('Veuillez sélectionner une classe avant de sanctionner.', 'error');
            return redirect(admin_url('suivi-disciplinaires'));
        }

        $parametreGlobal = ParametresGlobaux::first();
        $etablissementAnneesId =$parametreGlobal?->anneescolaire_id;

        if (!$isAdmin) {
            $educateur = Educateur::where('matricule', $currentUser->username)
                ->orWhere('id_educateurs', $currentUser->id ?? 0)
                ->first();

            $educateurId = $educateur?->id_educateurs ?? 0;

            $niveauxIds = EducateursScolaritesniveaux::where('educateurs_id', $educateurId)
                ->where('etablissementannees_id', $etablissementAnneesId)
                ->pluck('scolarites_niveaux_id');

            $classe = Classe::find($selectedClassId);
            if (!$classe || !in_array($classe->scolarites_niveaux_id, $niveauxIds->toArray())) {
                abort(403, 'Vous n\'êtes pas autorisé à sanctionner cette classe.');
            }
        }

        $eleves = Classeapprenant::with('apprenants')
            ->where('classes_id', $selectedClassId)
            ->when($etablissementAnneesId, function($q) use ($etablissementAnneesId) {
                $q->where('etablissementannees_id', $etablissementAnneesId);
            })
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->apprenants?->id_apprenants ?? $item->apprenants_id,
                    'nom' => optional($item->apprenants)->nom . ' ' . optional($item->apprenants)->prenom,
                    'matricule' => optional($item->apprenants)->matricule ?? ''
                ];
            })->filter(fn($e) => !empty($e['id']));

        $classe = Classe::find($selectedClassId);

        $content->header('Suivi Disciplinaire - Saisie Globale');
        $content->description('Sanctionner les apprenants de la classe : ' . ($classe?->nom_classe ?? ''));

        $content->body(view('admin.suivi_disciplinaires.saisie_globale', compact(
            'classe',
            'eleves',
            'selectedClassId',
            'etablissementAnneesId'
        )));

        return $content;
    }

    /**
     * Traite l'enregistrement global des sanctions soumises
     */
    public function storeSaisieGlobale(Request $request)
    {
        $currentUser = Auth::guard('admin')->user();
        $isAdmin = $currentUser && ($currentUser->isRole('administrator') || $currentUser->isAdministrator());

        $request->validate([
            'sanctions_groupes' => 'required|array',
        ]);

        $educateurId = null;
        if (!$isAdmin) {
            $educateur = Educateur::where('matricule', $currentUser->username)
                ->orWhere('id_educateurs', $currentUser->id ?? 0)
                ->first();
            $educateurId = $educateur?->id_educateurs ?? null;
        }

        foreach ($request->sanctions_groupes as $groupe) {
            $description = $groupe['description'] ?? null;
            $niveau = $groupe['niveau'] ?? 1;
            $sanction = $groupe['sanction'] ?? null;
            $eleveIds = $groupe['eleve_ids'] ?? [];

            if (!empty($description) && !empty($sanction) && !empty($eleveIds)) {
                foreach ($eleveIds as $apprenantId) {
                    SuiviDisciplinaire::create([
                        'educateurs' => $educateurId,
                        'apprenants_id' => $apprenantId,
                        'description' => $description,
                        'niveau' => $niveau,
                        'sanction' => $sanction,
                        'created_by' => Auth::id(),
                    ]);
                }
            }
        }

        admin_toastr('Sanctions disciplinaires enregistrées avec succès !', 'success');
        return response()->redirectTo(admin_url('suivi-disciplinaires?classes_id=' . $request->get('classes_id')))->header('X-PJAX', '');
    }
}