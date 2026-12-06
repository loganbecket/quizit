<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class LatinSetSeeder extends Seeder
{
    /**
     * Give the newest user the Latin quiz review set, unless they already have it.
     */
    public function run(): void
    {
        $user = User::query()->latest('id')->first();

        if ($user === null) {
            $this->command?->warn('No users exist yet. Register an account first.');

            return;
        }

        $title = 'Latin Quiz Review: Roman Life and Mythology';

        if ($user->studySets()->where('title', $title)->exists()) {
            return;
        }

        $studySet = $user->studySets()->create(['title' => $title]);
        $studySet->replaceCards($this->cards());
    }

    /**
     * Get the cards for the Latin set.
     *
     * @return array<int, array{term: string, definition: string}>
     */
    private function cards(): array
    {
        return [
            ['term' => 'Freedman', 'definition' => 'A slave who has been set free'],
            ['term' => 'Manumission', 'definition' => 'The Roman word for freeing a slave'],
            ['term' => 'Spartacus', 'definition' => 'A slave trained as a gladiator who led a rebellion against the Roman army'],
            ['term' => 'Toga Praetexta', 'definition' => 'A toga with a purple border'],
            ['term' => 'Tunica', 'definition' => 'A long undershirt for everyone'],
            ['term' => 'Stola', 'definition' => 'A dress for women'],
            ['term' => 'Palla', 'definition' => 'A shawl or wrap for women'],
            ['term' => 'Pater Familias', 'definition' => 'The supreme head of the family'],
            ['term' => 'Patria Potestas', 'definition' => 'Fatherly power'],
            ['term' => 'Icarus', 'definition' => 'Died because he flew too close to the sun'],
            ['term' => 'Colosseum', 'definition' => 'Where gladiators fought'],
            ['term' => 'Circus Maximus', 'definition' => 'A big circle where chariots raced'],
            ['term' => 'Gladiator asymmetry', 'definition' => 'Fish vs. fisherman'],
            ['term' => 'Milestone', 'definition' => 'A stone that tells you how many miles away you are from Rome'],
            ['term' => 'Groma', 'definition' => 'A device for making straight lines'],
            ['term' => 'Shape of Roman Roads', 'definition' => 'Sloped, so rain water runs off'],
            ['term' => 'Prometheus\' Theft', 'definition' => 'Steals fire from Zeus'],
            ['term' => 'Pandora\'s Box', 'definition' => 'The box of evil that Pandora opens'],
            ['term' => 'Punic War Participants', 'definition' => 'Rome and Carthage'],
            ['term' => 'Ancient Naval Combat', 'definition' => 'Ships rowed by slaves; fought by ramming into each other'],
            ['term' => 'Oath of Hannibal', 'definition' => 'To hate Rome forever'],
            ['term' => 'Scipio Africanus', 'definition' => 'The general who defeated Hannibal'],
            ['term' => 'Eris', 'definition' => 'Goddess of strife'],
            ['term' => 'Golden Apple', 'definition' => '"To the most beautiful" was written on it'],
            ['term' => 'Helen', 'definition' => 'The most beautiful woman in the world; caused the Trojan War'],
            ['term' => 'Paris', 'definition' => 'Judge of the beauty contest'],
            ['term' => 'Trojan Horse', 'definition' => 'A giant wooden horse with Greek soldiers hidden inside, used to get into Troy'],
            ['term' => 'Sinon', 'definition' => 'The Greek who tricked the Trojans into bringing the Trojan Horse into the city'],
            ['term' => 'Aeneas', 'definition' => 'A Trojan hero (son of Venus)'],
            ['term' => 'Romulus', 'definition' => 'One of the twins who founded Rome; saw the bigger sign and killed Remus'],
            ['term' => 'Remus', 'definition' => 'One of the twins who founded Rome; saw the first sign'],
            ['term' => 'Alba Longa', 'definition' => 'Where Romulus and Remus were born'],
            ['term' => 'Zeus', 'definition' => 'King of the gods; controls weather and storms; symbol is the lightning bolt'],
            ['term' => 'Poseidon', 'definition' => 'King of the sea; his kids are rivers and streams; symbol is the trident'],
            ['term' => 'Athena', 'definition' => 'Goddess of wisdom, craft, and warfare; daughter of Zeus; identified by a combo of women\'s dress and armor'],
            ['term' => 'Hermes', 'definition' => 'God of travel, thieves, and messengers; wears a hat and winged sandals and carries a wand'],
            ['term' => 'Demeter', 'definition' => 'Goddess of plants and crops'],
            ['term' => 'Persephone', 'definition' => 'Demeter\'s daughter; abducted by Hades and made queen of the underworld'],
            ['term' => 'Hephaestus', 'definition' => 'God of craftsmanship and metalwork; married to Aphrodite; crippled after being thrown off Mt. Olympus'],
            ['term' => 'Artemis', 'definition' => 'Goddess of the moon; archer; Apollo\'s twin'],
            ['term' => 'Apollo', 'definition' => 'God of the sun; archer; Artemis\'s twin'],
            ['term' => 'Hera', 'definition' => 'Queen of the gods; protector of marriages; symbol is the peacock'],
            ['term' => 'Aphrodite', 'definition' => 'Goddess of love; no parents; married to Hephaestus; symbol is the dove'],
            ['term' => 'Ares', 'definition' => 'God of war; symbols are armor, sword, and spear'],
            ['term' => 'Hestia', 'definition' => 'Goddess of the hearth and home; often left at home; gentlest of the Olympians; symbol is the hearth'],
            ['term' => 'Hydra', 'definition' => 'A snake that grows two more heads when one is chopped off; you have to burn the chopped-off neck to kill it'],
            ['term' => 'Nemean Lion', 'definition' => 'A lion with impenetrable skin; Hercules wears its coat as armor'],
            ['term' => 'Augean Stables', 'definition' => 'Stables with giant horses that make giant poop; Hercules washes it away with a river'],
            ['term' => 'Apotheosis', 'definition' => 'Becoming a god'],
            ['term' => 'Minotaur', 'definition' => 'Half bull, half man who lives in the labyrinth; defeated by Theseus'],
            ['term' => 'Medusa', 'definition' => 'A woman with snake hair; defeated by Perseus'],
            ['term' => 'Ariadne', 'definition' => 'The princess Theseus falls in love with; gives him a ball of yarn to escape the labyrinth'],
            ['term' => 'Argo', 'definition' => 'The first boat ever made; created by Jason'],
            ['term' => 'Golden Fleece', 'definition' => 'The special item Jason must acquire'],
            ['term' => 'Medea', 'definition' => 'The princess and witch that Jason falls in love with'],
            ['term' => 'Orpheus & Eurydice', 'definition' => 'Husband and wife; Eurydice is bitten by a snake; Orpheus plays for Hades, who promises to send her back if he doesn\'t look back, but he looks back'],
            ['term' => 'Arachne', 'definition' => 'The first spider; turned into a spider after losing a weaving contest against Athena'],
        ];
    }
}
