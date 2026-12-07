<?php

namespace Tests\Unit;

use App\Content\Support\VariablesGlobales;
use PHPUnit\Framework\TestCase;

class VariablesGlobalesTest extends TestCase
{
    private function remplacer(string $html, array $association): string
    {
        return (new VariablesGlobales(['association' => $association]))->remplacer($html);
    }

    public function test_remplace_les_variables_par_les_valeurs_echappees(): void
    {
        $this->assertSame(
            '<p>Siège : 1 rue des &lt;Lilas&gt;</p>',
            $this->remplacer('<p>Siège : {{ association:adresse }}</p>', ['adresse' => '1 rue des <Lilas>']),
        );
    }

    public function test_les_adresses_sur_plusieurs_lignes_gardent_leurs_retours_a_la_ligne(): void
    {
        $this->assertSame("1 rue A<br>\n75000 Paris", $this->remplacer('{{association:adresse}}', ['adresse' => "1 rue A\n75000 Paris"]));
    }

    public function test_un_e_mail_valide_devient_un_lien_et_un_placeholder_reste_du_texte(): void
    {
        $this->assertSame(
            '<a href="mailto:contact@acl.test">contact@acl.test</a>',
            $this->remplacer('{{ association:email }}', ['email' => 'contact@acl.test']),
        );
        $this->assertSame('[E-mail de contact]', $this->remplacer('{{ association:email }}', ['email' => '[E-mail de contact]']));
    }

    public function test_une_variable_inconnue_reste_visible(): void
    {
        $this->assertSame('{{ association:inconnu }}', $this->remplacer('{{ association:inconnu }}', []));
    }
}
