<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class EmploisDuTempsVigile
 * 
 * @property int $id_emploisvigiles
 * @property int $etablissementannees_id
 * @property int $vigiles_id
 * @property string|null $titre
 * @property string|null $salle
 * @property string|null $couleur
 * @property string|null $secteur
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
 * @property Etablissementannee $etablissementannee
 * @property Vigile $vigile
 *
 * @package App\Models
 */
class EmploisDuTempsVigile extends Model
{
	//use SoftDeletes;
	protected $table = 'emplois_du_temps_vigile';
	protected $primaryKey = 'id_emploisvigiles';

	protected $casts = [
		'etablissementannees_id' => 'int',
		'vigiles_id' => 'int',
		'date_debut' => 'datetime',
		'date_fin' => 'datetime',
		'created_by' => 'int',
		'updated_by' => 'int',
		'deleted_by' => 'int'
	];

	protected $fillable = [
		'etablissementannees_id',
		'vigiles_id',
		'titre',
		'salle',
		'couleur',
		'secteur',
		'date_debut',
		'date_fin',
		'statut',
		'created_by',
		'updated_by',
		'deleted_by'
	];

	public function etablissementannee()
	{
		return $this->belongsTo(Etablissementannee::class, 'etablissementannees_id');
	}

	public function vigile()
	{
		return $this->belongsTo(Vigile::class, 'vigiles_id');
	}
}
