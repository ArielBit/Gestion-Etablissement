<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class EmploisDuTempsClasse
 * 
 * @property int $id_emploisdclass
 * @property int $etablissementannees_id
 * @property int $professeurs
 * @property int $classes
 * @property int $matieres
 * @property string|null $titre
 * @property string|null $salle
 * @property string|null $couleur
 * @property string|null $type_seance
 * @property Carbon|null $date_debut
 * @property Carbon|null $date_fin
 * @property string|null $statut
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 * 
 * @property Affectation $affectation
 * @property Etablissementannee $etablissementannee
 *
 * @package App\Models
 */
class EmploisDuTempsClasse extends Model
{
	#use SoftDeletes;
	protected $table = 'emplois_du_temps_classe';
	protected $primaryKey = 'id_emploisdclass';

	protected $casts = [
		'etablissementannees_id' => 'int',
		'professeurs' => 'int',
		'classes' => 'int',
		'matieres' => 'int',
		'date_debut' => 'datetime',
		'date_fin' => 'datetime',
		'created_by' => 'int',
		'updated_by' => 'int',
		'deleted_by' => 'int'
	];

	protected $fillable = [
		'etablissementannees_id',
		'professeurs',
		'classes',
		'matieres',
		'titre',
		'salle',
		'couleur',
		'type_seance',
		'date_debut',
		'date_fin',
		'statut',
		'created_by',
		'updated_by',
		'deleted_by'
	];

	public function matieres()
	{
		return $this->belongsTo(Affectation::class, 'matieres','id_affectations');
	}
	public function classes()
	{
		return $this->belongsTo(Affectation::class, 'classes','id_affectations');
	}

	public function professeurs()
	{
		return $this->belongsTo(Affectation::class, 'professeurs','id_affectations'); 

	}
	
	public function etablissementannee()
	{
		return $this->belongsTo(Etablissementannee::class, 'etablissementannees_id');
	}
}
