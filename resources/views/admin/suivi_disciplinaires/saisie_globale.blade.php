<div class="box box-danger">
    <div class="box-header with-border">
        <h3 class="box-title">Formulaire de Sanction - Classe : <strong>{{ $classe->nom_classe ?? '' }}</strong></h3>
    </div>
    
    <form action="{{ admin_url('suivi-disciplinaires/saisie-globale') }}" method="POST" class="form-horizontal">
        @csrf
        <input type="hidden" name="classes_id" value="{{ $selectedClassId }}">

        <div class="box-body">
            <p class="text-muted">Sélectionnez un ou plusieurs élèves concernés, décrivez la faute commise, indiquez le niveau de gravité (1 à 4) ainsi que la sanction appliquée, puis ajoutez un autre groupe si nécessaire.</p>

            <div id="groupes-container">
                <!-- Bloc par défaut -->
                <div class="panel panel-default groupe-block" style="padding: 15px; margin-bottom: 15px; background: #f9f9f9;">
                    <div class="row">
                        <div class="col-sm-6">
                            <label>Élèves concernés <span class="text-red">*</span></label>
                            <select name="sanctions_groupes[0][eleve_ids][]" class="form-control select2-eleves" multiple required style="width: 100%;">
                                @foreach($eleves as $el)
                                    <option value="{{ $el['id'] }}">{{ $el['nom'] }} (Mat: {{ $el['matricule'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label>Niveau de Sanction (1 à 4) <span class="text-red">*</span></label>
                            <select name="sanctions_groupes[0][niveau]" class="form-control" required>
                                <option value="1">Niveau 1 (Avertissement)</option>
                                <option value="2">Niveau 2 (Convocation des parents de l'apprenant)</option>
                                <option value="3">Niveau 3 (Suspention de l'apprenant)</option>
                                <option value="4">Niveau 4 (Conseil de discipline)</option>
                            </select>
                        </div>
                        <div class="col-sm-3" style="padding-top: 25px;">
                            <button type="button" class="btn btn-danger btn-sm btn-supprimer-groupe pull-right" style="display:none;"><i class="fa fa-trash"></i> Supprimer ce groupe</button>
                        </div>
                    </div>

                    <div class="row" style="margin-top: 10px;">
                        <div class="col-sm-6">
                            <label>Description de la faute <span class="text-red">*</span></label>
                            <textarea name="sanctions_groupes[0][description]" class="form-control" rows="2" placeholder="Décrivez la faute ou le comportement..." required></textarea>
                        </div>
                        <div class="col-sm-6">
                            <label>Sanction Appliquée <span class="text-red">*</span></label>
                            <textarea name="sanctions_groupes[0][sanction]" class="form-control" rows="2" placeholder="Décrivez la sanction appliquée..." required></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="btn-ajouter-groupe" class="btn btn-default btn-sm"><i class="fa fa-plus"></i> Ajouter un autre groupe de sanction</button>
        </div>

        <div class="box-footer">
            <a href="{{ admin_url('suivi-disciplinaires?classes_id=' . $selectedClassId) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
            <button type="submit" class="btn btn-danger pull-right"><i class="fa fa-save"></i> Enregistrer les sanctions</button>
        </div>
    </form>
</div>

<!-- Script JavaScript pour dynamiser l'ajout de groupes et Select2 -->
<script>
    var groupeIndex = 0;

    document.getElementById('btn-ajouter-groupe').addEventListener('click', function() {
        // Libérer le focus actif pour éviter les erreurs d'accessibilité aria-hidden
        $(document.activeElement).blur();

        groupeIndex++;
        var container = document.getElementById('groupes-container');
        var premierBloc = container.querySelector('.groupe-block');
        
        var oldSelect = premierBloc.querySelector('.select2-eleves');
        
        // Détruire proprement Select2 sur le bloc source avant le clonage
        if ($(oldSelect).hasClass('select2-hidden-accessible')) {
            $(oldSelect).select2('destroy');
        }

        var nouveauBloc = premierBloc.cloneNode(true);

        // Réinitialiser Select2 sur l'ancien bloc source
        $(oldSelect).select2();

        // Mettre à jour les attributs name et vider les valeurs du nouveau bloc cloné
        var selectEleves = nouveauBloc.querySelector('select.select2-eleves');
        selectEleves.name = `sanctions_groupes[${groupeIndex}][eleve_ids][]`;
        $(selectEleves).val(null);

        var selectNiveau = nouveauBloc.querySelector('select[name*="[niveau]"]');
        selectNiveau.name = `sanctions_groupes[${groupeIndex}][niveau]`;
        selectNiveau.value = '1';

        var descTextarea = nouveauBloc.querySelector('textarea[name*="[description]"]');
        descTextarea.name = `sanctions_groupes[${groupeIndex}][description]`;
        descTextarea.value = '';

        var sanctionTextarea = nouveauBloc.querySelector('textarea[name*="[sanction]"]');
        sanctionTextarea.name = `sanctions_groupes[${groupeIndex}][sanction]`;
        sanctionTextarea.value = '';

        // Afficher et configurer le bouton de suppression
        var btnSupprimer = nouveauBloc.querySelector('.btn-supprimer-groupe');
        btnSupprimer.style.display = 'block';
        btnSupprimer.addEventListener('click', function() {
            var sel = nouveauBloc.querySelector('.select2-eleves');
            if ($(sel).hasClass('select2-hidden-accessible')) {
                $(sel).select2('destroy');
            }
            nouveauBloc.remove();
        });

        container.appendChild(nouveauBloc);
        
        // Initialiser Select2 sur le nouveau bloc cloné
        $(nouveauBloc.querySelector('.select2-eleves')).select2();
    });

    $(document).ready(function() {
        $('.select2-eleves').select2();
    });
</script>