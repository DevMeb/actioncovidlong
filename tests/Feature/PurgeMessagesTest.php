<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Form;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\Stache;
use Tests\TestCase;

class PurgeMessagesTest extends TestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();

        // Soumissions écrites dans un dossier jetable : les vraies ne sont jamais touchées.
        $this->dossierTemporaire = sys_get_temp_dir().'/acl-tests-'.uniqid();
        Stache::store('form-submissions')->directory($this->dossierTemporaire.'/forms');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    private function message(Carbon $date): string
    {
        $soumission = Form::find('contact')->makeSubmission()
            ->id((string) $date->timestamp)
            ->data(['nom' => 'Camille', 'email' => 'camille@example.test', 'message' => 'Bonjour']);
        $soumission->save();

        return (string) $soumission->id();
    }

    public function test_les_messages_de_plus_de_douze_mois_sont_supprimes_et_les_autres_gardes(): void
    {
        $ancien = $this->message(now()->subMonths(12)->subDay());
        $recent = $this->message(now()->subMonths(11));

        $this->artisan('formulaires:purger')->expectsOutputToContain('1 message')->assertSuccessful();

        $this->assertNull(FormSubmission::find($ancien));
        $this->assertNotNull(FormSubmission::find($recent));
    }

    public function test_la_purge_est_planifiee_chaque_nuit(): void
    {
        $evenements = collect(app(Schedule::class)->events())
            ->filter(fn ($evenement) => str_contains((string) $evenement->command, 'formulaires:purger'));

        $this->assertCount(1, $evenements);
        $this->assertSame('30 3 * * *', $evenements->first()->expression);
    }
}
