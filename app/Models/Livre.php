<?php
     namespace App\Models;
     
      use Illuminate\Database\Eloquent\Factories\HasFactory;
     use Illuminate\Database\Eloquent\Model;
     
    class Livre extends Model
      {
         use HasFactory;
   
        protected $table = 'livres';
    
        protected $fillable = [
            'titre',
          'auteur',
            'genre',
            'categorie_id',
          'description',
             'statut',
       ];
   
         public function categorie()
        {
            return $this->belongsTo(Categorie::class);
        }

         public function exemplaires()
        {
            return $this->hasMany(Exemplaire::class);
        }

        public function ajouterExemplaires(int $nombre): void
        {
            $dernier = $this->exemplaires()->count();

            for ($i = 1; $i <= $nombre; $i++) {
                $this->exemplaires()->create(['code' => 'LIV-' . $this->id . '-' . ($dernier + $i)]);
            }
        }

        public function scopeActifs($query)
        {
            return $query->whereNull('archived_at');
        }

        public function estArchive(): bool
        {
            return $this->archived_at !== null;
        }

        // Define relationships
         public function emprunts()
     {
            return $this->hasMany(Emprunt::class);
        }
    
       public function reservations()
        {
            return $this->hasMany(Reservation::class);
        }
    }