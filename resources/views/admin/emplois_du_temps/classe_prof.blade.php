@php
    $semaineNumero = \Carbon\Carbon::now()->isoWeek();
    $palettePastel = [
        '#e6dcfa',
        '#d7f7e7',
        '#dceeff',
        '#f9e2e7',
        '#e5dfd6',
        '#ffedd2',
        '#e8f6cf',
    ];
    $totalColonnes = count($jours) + 1;
@endphp

<style>
    .edt-poster {
        background-color: #ece6db;
        border-radius: 12px;
        padding: 24px 28px;
        border: 1px solid #dcd3c4;
        box-shadow: 0 6px 20px rgba(37, 8, 110, 0.08);
        font-family: 'Trebuchet MS', 'Segoe UI', sans-serif;
        color: #25086e;
    }

    .edt-admin-bar {
        background: #ffffff;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 18px;
        border: 1px solid #dfd7c8;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .edt-top-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }
    .edt-meta-box {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
        font-weight: 700;
        color: #25086e;
    }
    .edt-pill-badge {
        display: inline-block;
        min-width: 96px;
        text-align: center;
        padding: 6px 14px;
        border-radius: 14px;
        border: 2px dashed #7a68a6;
        background: #f6f2ea;
        font-size: 16px;
        font-weight: 800;
        color: #25086e;
    }
    .edt-hero-zone {
        text-align: center;
        margin-bottom: 18px;
    }
    .edt-annee-tag {
        font-size: 18px;
        font-weight: 800;
        color: #25086e;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .edt-main-title {
        display: inline-block;
        font-size: 42px;
        font-weight: 900;
        color: #fff8ea;
        background: #25086e;
        padding: 4px 26px;
        border-radius: 26px;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 0 #b8a9d9;
    }

    .edt-table-modern {
        width: 100%;
        border-collapse: separate;
        border-spacing: 4px;
        table-layout: fixed;
    }
    .edt-table-modern thead th {
        background-color: #25086e;
        color: #ffffff;
        text-align: center;
        font-size: 16px;
        font-weight: 800;
        padding: 11px 8px;
        border-radius: 6px;
        letter-spacing: 0.4px;
    }
    .edt-table-modern thead th.th-corner {
        width: 125px;
    }

    .edt-table-modern tbody td.td-time {
        background-color: #f6f2ea;
        color: #25086e;
        font-weight: 800;
        font-size: 12.5px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        padding: 8px 6px;
        border: 1px solid #e2d9c8;
    }

    .edt-table-modern tbody td.edt-slot {
        background-color: #faf7f2;
        border-radius: 6px;
        border: 1px solid #e5ddd0;
        vertical-align: middle;
        padding: 6px;
        height: 82px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .edt-table-modern tbody td.edt-slot:hover {
        background-color: #ffffff;
        border-color: #25086e;
        box-shadow: inset 0 0 0 2px #25086e;
    }
    .edt-table-modern tbody td.edt-slot.edt-readonly {
        cursor: default;
    }
    .edt-table-modern tbody td.edt-slot.edt-readonly:hover {
        background-color: #faf7f2;
        border-color: #e5ddd0;
        box-shadow: none;
    }

    .edt-table-modern tbody tr.row-pause-banner td.banner-full {
        background: linear-gradient(90deg, #ffe9b3 0%, #fff4d6 50%, #ffe9b3 100%);
        color: #25086e;
        font-weight: 900;
        font-size: 14px;
        letter-spacing: 2.5px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        border: 1px solid #e6c57a;
        padding: 10px 8px;
    }
    .edt-table-modern tbody tr.row-fin-banner td.banner-full {
        background: linear-gradient(90deg, #ffd6dc 0%, #ffe8ec 50%, #ffd6dc 100%);
        color: #6b0f2b;
        font-weight: 900;
        font-size: 14px;
        letter-spacing: 2px;
        text-align: center;
        vertical-align: middle;
        border-radius: 6px;
        border: 1px solid #e5a3b0;
        padding: 10px 8px;
    }

    .cours-tile {
        border-radius: 6px;
        padding: 7px 8px;
        margin-bottom: 5px;
        text-align: center;
        color: #25086e;
        box-shadow: 0 1px 3px rgba(37, 8, 110, 0.08);
        transition: transform 0.12s ease;
    }
    .cours-tile:last-child {
        margin-bottom: 0;
    }
    .cours-tile:hover {
        transform: translateY(-1px);
    }
    .cours-tile-titre {
        font-weight: 800;
        font-size: 12.5px;
        line-height: 1.25;
    }
    .cours-tile-detail {
        font-weight: 700;
        font-size: 11.5px;
        line-height: 1.25;
        margin-top: 3px;
    }

    .slot-plus {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #b7abc9;
        font-size: 16px;
    }
    .edt-table-modern tbody td.edt-slot:hover .slot-plus {
        color: #25086e;
    }

    .edt-footer-legend {
        margin-top: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 16px;
        font-weight: 700;
        color: #25086e;
    }
    .edt-stage-line {
        flex: 1;
        min-width: 240px;
        border-bottom: 2px dotted #25086e;
        padding-bottom: 2px;
        margin-left: 8px;
        font-weight: 600;
        font-size: 14px;
    }
    .edt-legend-items {
        display: flex;
        align-items: center;
        gap: 18px;
        font-size: 15px;
        font-weight: 700;
    }
</style>

<div class="edt-admin-bar">
    <div>
        <span class="label label-success" style="font-size:12px; padding:6px 10px;">
            <i class="fa fa-calendar"></i> Année active : <strong>{{ $anneeActiveLibelle }}</strong>
        </span>

        @unless($canEditEdt)
            <span class="label label-default" style="font-size:12px; padding:6px 10px; margin-left:6px;">
                <i class="fa fa-eye"></i> Lecture seule
            </span>
        @endunless

        @if($canEditEdt && $professeursList->isNotEmpty())
            <span style="margin-left: 10px; font-weight: 700; color: #25086e;">
                <i class="fa fa-user"></i> Professeur :
            </span>
            <select class="form-control input-sm" style="display:inline-block; width:auto; margin-left:4px;"
                    onchange="window.location.href='{{ admin_url('emplois-du-temps-classes-prof') }}?professeurs_id=' + this.value">
                @foreach($professeursList as $profItem)
                    @php
                        $pName = trim((optional($profItem->personnel)->nom ?? '') . ' ' . (optional($profItem->personnel)->prenom ?? ''));
                        $pLabel = $pName !== '' ? $pName : ($profItem->matricule ?? 'Prof #' . $profItem->id_professeurs);
                    @endphp
                    <option value="{{ $profItem->id_professeurs }}" {{ ($selectedProfId == $profItem->id_professeurs) ? 'selected' : '' }}>
                        {{ $pLabel }}
                    </option>
                @endforeach
            </select>
        @endif

        @if($classes->isNotEmpty())
            <span style="margin-left: 10px; font-weight: 700; color: #25086e;">
                <i class="fa fa-users"></i> Classes enseignées :
            </span>
            <div class="btn-group" style="display:inline-flex; gap:5px; flex-wrap:wrap; margin-left:4px;">
                @foreach($classes as $cls)
                    @php
                        $clsUrl = admin_url('emplois-du-temps-classes-prof?classes_id=' . $cls->id_classes)
                            . ($canEditEdt && $selectedProfId ? '&professeurs_id=' . $selectedProfId : '');
                    @endphp
                    <a href="{{ $clsUrl }}"
                       class="btn btn-xs {{ ($selectedClassId == $cls->id_classes) ? 'btn-primary' : 'btn-default' }}">
                        {{ $cls->nom_classe }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if($selectedClassId && $etablissementAnneesId && $canEditEdt)
        <button type="button" class="btn btn-sm btn-success" onclick="openAddRowModal()">
            <i class="fa fa-plus"></i> Ajouter une case / ligne horaire
        </button>
    @endif
</div>

@if(!$etablissementAnneesId)
    <div class="alert alert-danger">
        <i class="fa fa-warning"></i> Aucune année scolaire active n'est configurée dans les paramètres globaux.
    </div>
@elseif($classes->isEmpty())
    <div class="alert alert-warning text-center" style="padding: 25px; border-radius: 8px;">
        <i class="fa fa-exclamation-triangle fa-lg"></i> Aucune classe affectée à ce professeur pour l'année scolaire active ({{ $anneeActiveLibelle }}).
    </div>
@elseif(!$selectedClassId)
    <div class="alert alert-info text-center" style="padding: 25px; border-radius: 8px;">
        <i class="fa fa-info-circle fa-lg"></i> Veuillez sélectionner l'une de vos classes ci-dessus pour afficher son emploi du temps.
    </div>
@else
    <div class="edt-poster">
        <div class="edt-top-header">
            <div class="edt-meta-box">
                <span>Classe :</span>
                <span class="edt-pill-badge">{{ $selectedClasse->nom_classe ?? '' }}</span>
            </div>

            <div class="edt-meta-box">
                <span>Semaine n° :</span>
                <span class="edt-pill-badge">{{ $semaineNumero }}</span>
            </div>
        </div>

        <div class="edt-hero-zone">
           <div class="edt-annee-tag">
                 <span>Année Scolaire :</span>
                 <span class="edt-pill-badge">{{ $anneeActiveLibelle }}</span>
                 </div> <br>
            <div class="edt-main-title">Mon emploi du temps</div>
        </div>

        <div class="table-responsive">
            <table class="edt-table-modern">
                <thead>
                    <tr>
                        <th class="th-corner">Heure</th>
                        @foreach($jours as $jourNum => $jourLabel)
                            <th>{{ ucfirst(mb_strtolower($jourLabel)) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($creneaux as $index => $creneau)
                        @php
                            $type = $creneau['type'] ?? 'cours';
                        @endphp

                        @if($type === 'pause_1030' || $type === 'pause_1230')
                            <tr class="row-pause-banner">
                                <td class="banner-full" colspan="{{ $totalColonnes }}">
                                    <i class="fa fa-coffee"></i> {{ $creneau['texte'] ?? 'PAUSE' }} ({{ $creneau['label'] }})
                                </td>
                            </tr>
                        @elseif($type === 'fin_cours')
                            <tr class="row-fin-banner">
                                <td class="banner-full" colspan="{{ $totalColonnes }}">
                                    <i class="fa fa-bell-slash"></i> {{ $creneau['texte'] ?? 'FIN DES COURS (17H00)' }}
                                </td>
                            </tr>
                        @else
                            @php
                                $creneauKey = $creneau['debut'] . '-' . $creneau['fin'] . (!empty($creneau['custom']) ? '-c' : '-d');
                            @endphp
                            <tr>
                                <td class="td-time">{{ $creneau['label'] }}</td>

                                @foreach($jours as $jourNum => $jourLabel)
                                    @php
                                        $cellItems = $seancesParCase[$creneauKey][$jourNum] ?? [];
                                    @endphp
                                    <td class="edt-slot {{ !$canEditEdt ? 'edt-readonly' : '' }}"
                                        data-jour="{{ $jourNum }}"
                                        data-jour-label="{{ $jourLabel }}"
                                        data-debut="{{ $creneau['debut'] }}"
                                        data-fin="{{ $creneau['fin'] }}"
                                        @if($canEditEdt) onclick="handleCellClick(this)" @endif>

                                        @if(count($cellItems) > 0)
                                            @foreach($cellItems as $itemIndex => $item)
                                                @php
                                                    $isTempsLibreItem = (($item['type_seance'] ?? '') === 'Temps libre') || (($item['matiere'] ?? '') === 'Temps libre');
                                                    $bgColor = $isTempsLibreItem
                                                        ? '#f1f0f5'
                                                        : (($item['couleur'] && $item['couleur'] !== '#e8f4fd')
                                                            ? $item['couleur']
                                                            : $palettePastel[($index + $jourNum + $itemIndex) % count($palettePastel)]);
                                                    $isEval = str_contains(mb_strtolower($item['type_seance'] ?? ''), 'eval') || str_contains(mb_strtolower($item['type_seance'] ?? ''), 'exam');
                                                    $isDevoir = str_contains(mb_strtolower($item['type_seance'] ?? ''), 'devoir') || str_contains(mb_strtolower($item['type_seance'] ?? ''), 'td');
                                                @endphp
                                                <div class="cours-tile"
                                                     style="background-color: {{ $bgColor }}; {{ !$canEditEdt ? 'cursor: default;' : '' }}"
                                                     @if($canEditEdt) onclick="event.stopPropagation(); openEditModal({{ json_encode($item) }}, {{ $jourNum }}, '{{ $jourLabel }}')" @endif>
                                                    <div class="cours-tile-titre">
                                                        @if($isEval)<i class="fa fa-asterisk" style="margin-right:3px;"></i>@endif
                                                        @if($isDevoir)<i class="fa fa-arrow-up" style="transform: rotate(45deg); margin-right:3px;"></i>@endif
                                                        {{ $item['matiere'] }}
                                                    </div>
                                                    @unless($isTempsLibreItem)
                                                        <div class="cours-tile-detail">
                                                            {{ $item['professeur'] }}
                                                            @if(!empty($item['salle']))
                                                                — {{ $item['salle'] }}
                                                            @endif
                                                        </div>
                                                    @endunless
                                                    @if(!empty($item['statut']) && $item['statut'] !== 'Programmé')
                                                        <div style="margin-top:3px;">
                                                            <span class="label label-warning">{{ $item['statut'] }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @elseif($canEditEdt)
                                            <div class="slot-plus" title="Cliquer pour ajouter un cours">
                                                <i class="fa fa-plus-circle"></i>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

@endif

@if($canEditEdt)
<!-- Modale Insertion / Modification / Suppression d'un créneau -->
<div class="modal fade" id="edtModal" tabindex="-1" role="dialog" aria-labelledby="edtModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="edtCellForm">
                @csrf
                <input type="hidden" name="id" id="edt_id">
                <input type="hidden" name="classes_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="jour" id="edt_jour">

                <div class="modal-header" style="background:#25086e; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="edtModalLabel">Gérer le créneau</h4>
                </div>

                <div class="modal-body">
                    <div class="form-group">
                        <label for="edt_jour_display">Jour sélectionné</label>
                        <input type="text" id="edt_jour_display" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="edt_affectation_id">Matière & Professeur (Année active) <span class="text-danger">*</span></label>
                        <select name="affectation_id" id="edt_affectation_id" class="form-control" required>
                            <option value="">-- Choisir une matière ou temps libre --</option>
                            <option value="temps_libre">Temps libre (aucun cours prévu)</option>
                            @foreach($affectations as $aff)
                                @php
                                    $mat = optional($aff->matieres)->nom_matiere ?? 'Matière #' . $aff->id_affectations;
                                    $pers = optional($aff->professeurs)->personnel;
                                    $prof = trim(($pers->nom ?? '') . ' ' . ($pers->prenom ?? ''));
                                @endphp
                                <option value="{{ $aff->id_affectations }}">
                                    {{ $mat }} — {{ $prof ?: 'Professeur #' . $aff->id_affectations }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_heure_debut">Heure de début <span class="text-danger">*</span></label>
                                <input type="time" name="heure_debut" id="edt_heure_debut" class="form-control" min="07:00" max="17:00" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_heure_fin">Heure de fin (max 17h00) <span class="text-danger">*</span></label>
                                <input type="time" name="heure_fin" id="edt_heure_fin" class="form-control" min="07:00" max="17:00" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edt_type_seance">Type / Badge</label>
                                <select name="type_seance" id="edt_type_seance" class="form-control">
                                    <option value="Cours">Cours</option>
                                    <option value="Évaluation">Évaluation</option>
                                    <option value="Devoir à rendre">Devoir à rendre</option>
                                    <option value="Temps libre">Temps libre</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edt_statut">Statut</label>
                                <select name="statut" id="edt_statut" class="form-control">
                                    <option value="Programmé">Programmé</option>
                                    <option value="Annulé">Annulé</option>
                                    <option value="reporté">reporté</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="edt_salle">Salle</label>
                                <input type="text" name="salle" id="edt_salle" class="form-control" placeholder="Ex: Salle : 02">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edt_couleur">Couleur pastel de la case</label>
                        <input type="color" name="couleur" id="edt_couleur" class="form-control" value="#e6dcfa">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" id="btnDeleteCell" class="btn btn-danger pull-left" style="display:none;" onclick="deleteCurrentCell()">
                        <i class="fa fa-trash"></i> Supprimer
                    </button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modale Ajout d'une nouvelle case / ligne à la position souhaitée -->
<div class="modal fade" id="addRowModal" tabindex="-1" role="dialog" aria-labelledby="addRowModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="addRowForm">
                @csrf
                <input type="hidden" name="classes_id" value="{{ $selectedClassId }}">

                <div class="modal-header" style="background:#25086e; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="addRowModalLabel">Ajouter une case horaire à la position souhaitée</h4>
                </div>

                <div class="modal-body">
                    <div class="form-group">
                        <label for="row_position">Position dans le tableau <span class="text-danger">*</span></label>
                        <select name="position" id="row_position" class="form-control" required>
                            @foreach($creneaux as $idx => $c)
                                <option value="{{ $idx }}">Insérer avant : {{ $c['label'] }} ({{ $c['texte'] ?? 'Créneau' }})</option>
                            @endforeach
                            <option value="{{ count($creneaux) }}" selected>Insérer à la fin du tableau</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="row_type">Type de ligne</label>
                        <select name="type" id="row_type" class="form-control">
                            <option value="cours" selected>Créneau de cours (cases Lundi - Vendredi)</option>
                            <option value="pause_1030">Séparateur Pause (10h30)</option>
                            <option value="pause_1230">Séparateur Pause (12h30)</option>
                            <option value="fin_cours">Séparateur Fin des cours (17h00)</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="row_debut">Heure de début <span class="text-danger">*</span></label>
                                <input type="time" name="heure_debut" id="row_debut" class="form-control" value="10:30" min="07:00" max="17:00" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="row_fin">Heure de fin (max 17h00) <span class="text-danger">*</span></label>
                                <input type="time" name="heure_fin" id="row_fin" class="form-control" value="11:30" min="07:00" max="17:00" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-plus"></i> Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function handleCellClick(td) {
        const jour = td.getAttribute('data-jour');
        const jourLabel = td.getAttribute('data-jour-label');
        const debut = td.getAttribute('data-debut');
        const fin = td.getAttribute('data-fin');

        document.getElementById('edtModalLabel').innerText = 'Ajouter un cours — ' + jourLabel;
        document.getElementById('edt_id').value = '';
        document.getElementById('edt_jour').value = jour;
        document.getElementById('edt_jour_display').value = jourLabel;
        document.getElementById('edt_affectation_id').value = '';
        document.getElementById('edt_heure_debut').value = debut;
        document.getElementById('edt_heure_fin').value = fin;
        document.getElementById('edt_type_seance').value = 'Cours';
        document.getElementById('edt_statut').value = 'Programmé';
        document.getElementById('edt_salle').value = '';
        document.getElementById('edt_couleur').value = '#e6dcfa';
        document.getElementById('btnDeleteCell').style.display = 'none';

        $('#edtModal').modal('show');
    }

    function openEditModal(item, jour, jourLabel) {
        const isLibre = (item.type_seance === 'Temps libre') || (item.matiere === 'Temps libre');

        document.getElementById('edtModalLabel').innerText = 'Modifier / Supprimer — ' + jourLabel;
        document.getElementById('edt_id').value = item.id;
        document.getElementById('edt_jour').value = jour;
        document.getElementById('edt_jour_display').value = jourLabel;
        document.getElementById('edt_affectation_id').value = isLibre ? 'temps_libre' : (item.affectation_id || '');
        document.getElementById('edt_heure_debut').value = item.heure_debut || '08:00';
        document.getElementById('edt_heure_fin').value = item.heure_fin || '09:00';
        document.getElementById('edt_type_seance').value = item.type_seance || 'Cours';
        document.getElementById('edt_statut').value = item.statut || 'Programmé';
        document.getElementById('edt_salle').value = item.salle || '';
        document.getElementById('edt_couleur').value = item.couleur || '#e6dcfa';
        document.getElementById('btnDeleteCell').style.display = 'inline-block';

        $('#edtModal').modal('show');
    }

    function openAddRowModal() {
        $('#addRowModal').modal('show');
    }

    document.getElementById('addRowForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch("{{ admin_url('emplois-du-temps-classes-prof/row/add') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.message || 'Erreur lors de l\'ajout de la case.');
                return;
            }
            $('#addRowModal').modal('hide');
            window.location.reload();
        })
        .catch(() => alert('Erreur réseau lors de l\'ajout.'));
    });

    document.getElementById('edtCellForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch("{{ admin_url('emplois-du-temps-classes-prof/cell/save') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.message || 'Erreur lors de l\'enregistrement.');
                return;
            }
            $('#edtModal').modal('hide');
            window.location.reload();
        })
        .catch(() => alert('Erreur réseau lors de l\'enregistrement.'));
    });

    function deleteCurrentCell() {
        const id = document.getElementById('edt_id').value;
        if (!id) return;
        if (!confirm('Voulez-vous vraiment supprimer ce créneau de l\'emploi du temps ?')) return;

        fetch("{{ admin_url('emplois-du-temps-classes-prof/cell') }}/" + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.message || 'Erreur lors de la suppression.');
                return;
            }
            $('#edtModal').modal('hide');
            window.location.reload();
        })
        .catch(() => alert('Erreur réseau lors de la suppression.'));
    }
</script>
@endif