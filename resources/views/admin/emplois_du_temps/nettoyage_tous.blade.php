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

@include('admin.emplois_du_temps._style_vigile')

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

        <span style="margin-left: 10px; font-weight: 700; color: #25086e;">
            <i class="fa fa-filter"></i> Agent :
        </span>
        <select class="form-control input-sm" style="display:inline-block; width:auto; margin-left:4px;"
                onchange="applyNettoyageFilter('personnels_nettoyage_id', this.value)">
            <option value="">Tous les agents</option>
            @foreach($agentsList as $aItem)
                <option value="{{ $aItem->id_nettoyage }}" {{ ($filterAgentId == $aItem->id_nettoyage) ? 'selected' : '' }}>
                    {{ $aItem->personnel ? trim($aItem->personnel->nom . ' ' . $aItem->personnel->prenom) : ('Agent #' . $aItem->id_nettoyage) }}
                </option>
            @endforeach
        </select>

        @if(!empty($batimentsDisponibles))
            <span style="margin-left: 8px; font-weight: 700; color: #25086e;">
                <i class="fa fa-building"></i> Bâtiment :
            </span>
            <select class="form-control input-sm" style="display:inline-block; width:auto; margin-left:4px;"
                    onchange="applyNettoyageFilter('batiment', this.value)">
                <option value="">Tous les bâtiments</option>
                @foreach($batimentsDisponibles as $bat)
                    <option value="{{ $bat }}" {{ ($filterBatiment === $bat) ? 'selected' : '' }}>{{ $bat }}</option>
                @endforeach
            </select>
        @endif

        @if(!empty($secteursDisponibles))
            <span style="margin-left: 8px; font-weight: 700; color: #25086e;">
                <i class="fa fa-map-marker"></i> Secteur :
            </span>
            <select class="form-control input-sm" style="display:inline-block; width:auto; margin-left:4px;"
                    onchange="applyNettoyageFilter('secteur', this.value)">
                <option value="">Tous les secteurs</option>
                @foreach($secteursDisponibles as $sec)
                    <option value="{{ $sec }}" {{ ($filterSecteur === $sec) ? 'selected' : '' }}>{{ $sec }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if($etablissementAnneesId && $canEditEdt)
        <button type="button" class="btn btn-sm btn-success" onclick="openAddRowModal()">
            <i class="fa fa-plus"></i> Ajouter une case / ligne horaire
        </button>
    @endif
</div>

@if(!$etablissementAnneesId)
    <div class="alert alert-danger">
        <i class="fa fa-warning"></i> Aucune année scolaire active n'est configurée dans les paramètres globaux.
    </div>
@else
    <div class="edt-poster">
        <div class="edt-top-header">
            <div class="edt-meta-box">
                <span>Effectif :</span>
                <span class="edt-pill-badge">{{ $agentsList->count() }} Agent(s)</span>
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
            <div class="edt-main-title">Programme Nettoyage</div>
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
                        @php $type = $creneau['type'] ?? 'cours'; @endphp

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
                                    @php $cellItems = $seancesParCase[$creneauKey][$jourNum] ?? []; @endphp
                                    <td class="edt-slot {{ !$canEditEdt ? 'edt-readonly' : '' }}"
                                        data-jour="{{ $jourNum }}"
                                        data-jour-label="{{ $jourLabel }}"
                                        data-debut="{{ $creneau['debut'] }}"
                                        data-fin="{{ $creneau['fin'] }}"
                                        @if($canEditEdt) onclick="handleCellClick(this)" @endif>

                                        @if(count($cellItems) > 0)
                                            @foreach($cellItems as $itemIndex => $item)
                                                @php
                                                    $isLibre = (($item['secteur'] ?? '') === 'Temps libre');
                                                    $bgColor = $isLibre
                                                        ? '#f1f0f5'
                                                        : (($item['couleur'] && $item['couleur'] !== '#e8f4fd')
                                                            ? $item['couleur']
                                                            : $palettePastel[($index + $jourNum + $itemIndex) % count($palettePastel)]);
                                                @endphp
                                                <div class="cours-tile"
                                                     style="background-color: {{ $bgColor }}; {{ !$canEditEdt ? 'cursor: default;' : '' }}"
                                                     @if($canEditEdt) onclick="event.stopPropagation(); openEditModal({{ json_encode($item) }}, {{ $jourNum }}, '{{ $jourLabel }}')" @endif>
                                                    <div class="cours-tile-titre">
                                                        <i class="fa fa-broom"></i> {{ $item['agent_nom'] }}
                                                    </div>
                                                    <div class="cours-tile-detail">
                                                        {{ $item['secteur'] }}
                                                        @if(!$isLibre && !empty($item['batiment']))
                                                            — {{ $item['batiment'] }}
                                                        @endif
                                                    </div>
                                                    <div class="cours-tile-service">
                                                        Service : {{ $item['heure_service'] }}
                                                    </div>
                                                    @if(!empty($item['statut']) && $item['statut'] !== 'Programmé')
                                                        <div style="margin-top:2px;"><span class="label label-warning">{{ $item['statut'] }}</span></div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @elseif($canEditEdt)
                                            <div class="slot-plus" title="Cliquer pour affecter un agent">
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

<script>
    function applyNettoyageFilter(param, value) {
        const url = new URL(window.location.href);
        if (value) {
            url.searchParams.set(param, value);
        } else {
            url.searchParams.delete(param);
        }
        window.location.href = url.toString();
    }
</script>

@if($canEditEdt)
<div class="modal fade" id="edtModal" tabindex="-1" role="dialog" aria-labelledby="edtModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="edtCellForm">
                @csrf
                <input type="hidden" name="id" id="edt_id">
                <input type="hidden" name="jour" id="edt_jour">

                <div class="modal-header" style="background:#25086e; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="edtModalLabel">Affecter un agent et un secteur</h4>
                </div>

                <div class="modal-body">
                    <div class="form-group">
                        <label for="edt_jour_display">Jour sélectionné</label>
                        <input type="text" id="edt_jour_display" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="edt_personnels_nettoyage_id">Personnel de nettoyage <span class="text-danger">*</span></label>
                        <select name="personnels_nettoyage_id" id="edt_personnels_nettoyage_id" class="form-control" required>
                            <option value="">-- Choisir un agent --</option>
                            @foreach($agentsList as $aItem)
                                <option value="{{ $aItem->id_nettoyage }}">
                                    {{ $aItem->personnel ? trim($aItem->personnel->nom . ' ' . $aItem->personnel->prenom) : ('Agent #' . $aItem->id_nettoyage) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edt_batiment">Bâtiment</label>
                        <input type="text" name="batiment" id="edt_batiment" class="form-control" list="listeBatimentsTous" placeholder="Ex: Bâtiment A, Bâtiment B...">
                        <datalist id="listeBatimentsTous">
                            <option value="Bâtiment A">
                            <option value="Bâtiment B">
                            <option value="Bâtiment C">
                            <option value="Administration">
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label for="edt_secteur">Secteur / Classes à nettoyer <span class="text-danger">*</span></label>
                        <input type="text" name="secteur" id="edt_secteur" class="form-control" list="listeSecteursTousNettoyage" placeholder="Ex: Classes de 5ème, Classes de Seconde, Temps libre..." required>
                        <datalist id="listeSecteursTousNettoyage">
                            <option value="Temps libre">
                            <option value="Classes de 6ème">
                            <option value="Classes de 5ème">
                            <option value="Classes de 4ème">
                            <option value="Classes de 3ème">
                            <option value="Classes de Seconde">
                            <option value="Classes de Première">
                            <option value="Classes de Terminale">
                        </datalist>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_heure_debut">Heure de début de service <span class="text-danger">*</span></label>
                                <input type="time" name="heure_debut" id="edt_heure_debut" class="form-control" min="07:00" max="17:00" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_heure_fin">Heure de fin de service (max 17h00) <span class="text-danger">*</span></label>
                                <input type="time" name="heure_fin" id="edt_heure_fin" class="form-control" min="07:00" max="17:00" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_statut">Statut</label>
                                <select name="statut" id="edt_statut" class="form-control">
                                    <option value="Programmé">Programmé</option>
                                    <option value="Annulé">Annulé</option>
                                    <option value="reporté">reporté</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edt_couleur">Couleur pastel</label>
                                <input type="color" name="couleur" id="edt_couleur" class="form-control" value="#e6dcfa">
                            </div>
                        </div>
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

<div class="modal fade" id="addRowModal" tabindex="-1" role="dialog" aria-labelledby="addRowModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="addRowForm">
                @csrf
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
                            <option value="cours" selected>Créneau de service (cases Lundi - Vendredi)</option>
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
        document.getElementById('edtModalLabel').innerText = 'Affecter un agent — ' + td.getAttribute('data-jour-label');
        document.getElementById('edt_id').value = '';
        document.getElementById('edt_jour').value = td.getAttribute('data-jour');
        document.getElementById('edt_jour_display').value = td.getAttribute('data-jour-label');
        document.getElementById('edt_personnels_nettoyage_id').value = '{{ $filterAgentId ?? '' }}';
        document.getElementById('edt_batiment').value = '{{ $filterBatiment ?? '' }}';
        document.getElementById('edt_secteur').value = '';
        document.getElementById('edt_heure_debut').value = td.getAttribute('data-debut');
        document.getElementById('edt_heure_fin').value = td.getAttribute('data-fin');
        document.getElementById('edt_statut').value = 'Programmé';
        document.getElementById('edt_couleur').value = '#e6dcfa';
        document.getElementById('btnDeleteCell').style.display = 'none';
        $('#edtModal').modal('show');
    }

    function openEditModal(item, jour, jourLabel) {
        document.getElementById('edtModalLabel').innerText = 'Modifier / Supprimer — ' + jourLabel;
        document.getElementById('edt_id').value = item.id;
        document.getElementById('edt_jour').value = jour;
        document.getElementById('edt_jour_display').value = jourLabel;
        document.getElementById('edt_personnels_nettoyage_id').value = item.personnels_nettoyage_id || '';
        document.getElementById('edt_batiment').value = item.batiment || '';
        document.getElementById('edt_secteur').value = item.secteur || '';
        document.getElementById('edt_heure_debut').value = item.heure_debut || '08:00';
        document.getElementById('edt_heure_fin').value = item.heure_fin || '09:00';
        document.getElementById('edt_statut').value = item.statut || 'Programmé';
        document.getElementById('edt_couleur').value = item.couleur || '#e6dcfa';
        document.getElementById('btnDeleteCell').style.display = 'inline-block';
        $('#edtModal').modal('show');
    }

    function openAddRowModal() {
        $('#addRowModal').modal('show');
    }

    document.getElementById('addRowForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch("{{ admin_url('emploi-personnels-nettoyage/row/add') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: new FormData(this)
        }).then(async r => {
            const d = await r.json();
            if (!r.ok || !d.success) return alert(d.message || 'Erreur');
            $('#addRowModal').modal('hide');
            window.location.reload();
        }).catch(() => alert('Erreur réseau'));
    });

    document.getElementById('edtCellForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch("{{ admin_url('emploi-personnels-nettoyage/cell/save') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: new FormData(this)
        }).then(async r => {
            const d = await r.json();
            if (!r.ok || !d.success) return alert(d.message || 'Erreur');
            $('#edtModal').modal('hide');
            window.location.reload();
        }).catch(() => alert('Erreur réseau'));
    });

    function deleteCurrentCell() {
        const id = document.getElementById('edt_id').value;
        if (!id || !confirm('Supprimer cette affectation ?')) return;
        fetch("{{ admin_url('emploi-personnels-nettoyage/cell') }}/" + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(async r => {
            const d = await r.json();
            if (!r.ok || !d.success) return alert(d.message || 'Erreur');
            $('#edtModal').modal('hide');
            window.location.reload();
        }).catch(() => alert('Erreur réseau'));
    }
</script>
@endif