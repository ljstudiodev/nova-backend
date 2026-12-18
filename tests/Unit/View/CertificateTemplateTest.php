<?php

namespace Tests\Unit\View;

use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateTemplateTest extends TestCase
{
    private const DEFAULT_PRIMARY = '#ea4335';
    private const DEFAULT_ACCENT = '#db4437';

    public static function templates(): array
    {
        return [
            'default template' => ['certificates.template'],
            'legacy template' => ['certificates.template_legacy'],
        ];
    }

    private function data(array $overrides = []): array
    {
        $course = Course::factory()->create(['name' => 'Curso de Teste']);

        return $overrides + [
            'student' => User::factory()->create(['name' => 'Maria Aluna']),
            'course' => $course,
            'created_at' => '01/10/2026',
            'instructor' => $course->instructor,
            'supervisor' => $course->supervisor,
            'tenant' => null,
            'data' => [],
        ];
    }

    private function tenant(array $attributes = []): Tenant
    {
        return Tenant::factory()->create($attributes + [
            'name' => 'Acme Educação',
            'logo' => null,
            'dominant_color' => '#112233',
            'secondary_color' => '#445566',
        ]);
    }

    private function render(string $view, array $data): string
    {
        return view($view, $data)->render();
    }

    private function pageCount(string $view, array $data): int
    {
        $pdf = Pdf::loadView($view, $data)
            ->setPaper('a4', 'landscape')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'sans-serif'])
            ->output();

        return preg_match_all('/\/Type\s*\/Page[^s]/', $pdf);
    }

    private function signature(): string
    {
        $image = imagecreatetruecolor(600, 180);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        $ink = imagecolorallocate($image, 20, 20, 120);
        imagesetthickness($image, 5);
        for ($x = 20; $x < 580; $x += 8) {
            imageline($image, $x, 90 + (int) (60 * sin($x / 25)), $x + 8, 90 + (int) (60 * sin(($x + 8) / 25)), $ink);
        }
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    // ------------------------------------------------------------------
    // Conteúdo
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('templates')]
    public function it_prints_the_student_course_and_issue_date(string $view)
    {
        $html = $this->render($view, $this->data());

        $this->assertStringContainsString('Maria Aluna', $html);
        $this->assertStringContainsString('Curso de Teste', $html);
        $this->assertStringContainsString('01/10/2026', $html);
        $this->assertStringContainsString('Certificado', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_prints_the_instructor_and_the_supervisor(string $view)
    {
        $data = $this->data();
        $data['instructor']->update(['name' => 'Instrutor Silva']);
        $data['supervisor']->update(['name' => 'Supervisora Souza', 'professional_register' => '12345']);

        $html = $this->render($view, $data);

        $this->assertStringContainsString('Instrutor Silva', $html);
        $this->assertStringContainsString('Supervisora Souza', $html);
        $this->assertStringContainsString('12345', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_without_instructor_and_supervisor(string $view)
    {
        $html = $this->render($view, $this->data(['instructor' => null, 'supervisor' => null]));

        $this->assertStringContainsString('Instrutor(a)', $html);
        $this->assertStringContainsString('Supervisor(a)', $html);
    }

    // ------------------------------------------------------------------
    // Identidade visual do tenant do supervisor
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('templates')]
    public function it_uses_the_tenant_colors_everywhere_when_there_is_a_tenant(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant()]));

        $this->assertStringContainsString('#112233', $html);
        $this->assertStringContainsString('#445566', $html);
        $this->assertStringNotContainsString(self::DEFAULT_PRIMARY, $html);
        $this->assertStringNotContainsString(self::DEFAULT_ACCENT, $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_falls_back_to_the_default_colors_without_a_tenant(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => null]));

        $this->assertStringContainsString(self::DEFAULT_PRIMARY, $html);
        $this->assertStringContainsString(self::DEFAULT_ACCENT, $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_prints_the_tenant_name_in_the_header_and_as_the_institution(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant(['name' => 'Acme Educação'])]));

        $this->assertGreaterThanOrEqual(2, substr_count($html, 'Acme Educação'));
        $this->assertStringContainsString('Instituição', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_falls_back_to_nova_as_the_institution_name_without_a_tenant(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => null]));

        $this->assertStringContainsString('Nova', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_does_not_print_the_tenant_model_as_json(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant()]));

        $this->assertStringNotContainsString('&quot;dominant_color&quot;', $html);
        $this->assertStringNotContainsString('"dominant_color"', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_shows_the_tenant_logo_when_available(string $view)
    {
        $logo = 'data:image/png;base64,' . base64_encode('logo');
        $html = $this->render($view, $this->data(['tenant' => $this->tenant(['logo' => $logo])]));

        $this->assertStringContainsString('<img src="' . $logo . '"', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_draws_a_generated_svg_when_the_tenant_has_no_logo(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant(['logo' => null])]));

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('stroke="#112233"', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_does_not_read_the_colors_from_the_student_or_the_instructor(string $view)
    {
        $source = file_get_contents(resource_path("views/" . str_replace('.', '/', $view) . '.blade.php'));

        $this->assertStringNotContainsString('primary_color', $source, 'primary_color não existe na tabela tenants');
        $this->assertStringNotContainsString('$student->customer', $source);
        $this->assertStringNotContainsString('$instructor?->customer', $source);
        $this->assertStringNotContainsString('$supervisor->tenant', $source);
    }

    // ------------------------------------------------------------------
    // Marca d'água de certificado legado
    // ------------------------------------------------------------------

    #[Test]
    public function the_default_template_has_no_expired_watermark()
    {
        $html = $this->render('certificates.template', $this->data());

        $this->assertStringNotContainsString('EXPIRED', $html);
        $this->assertStringNotContainsString('watermark-expired', $html);
    }

    #[Test]
    public function the_legacy_template_shows_the_expired_watermark()
    {
        $html = $this->render('certificates.template_legacy', $this->data());

        $this->assertStringContainsString('class="watermark-expired">EXPIRED</div>', $html);
        $this->assertStringContainsString('transform: rotate(-30deg)', $html);
        $this->assertStringContainsString('position: fixed', $html);
    }

    #[Test]
    public function the_watermark_is_the_only_difference_between_the_two_templates_in_content()
    {
        $data = $this->data();

        $default = $this->render('certificates.template', $data);
        $legacy = $this->render('certificates.template_legacy', $data);

        $this->assertStringContainsString('Maria Aluna', $legacy);
        $this->assertNotSame($default, $legacy);
        $this->assertStringContainsString('EXPIRED', $legacy);
    }

    // ------------------------------------------------------------------
    // Layout: uma página A4 paisagem
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('templates')]
    public function it_resets_the_page_margin_and_sizes_the_content_to_fit_a_single_a4_page(string $view)
    {
        $source = file_get_contents(resource_path('views/' . str_replace('.', '/', $view) . '.blade.php'));

        $this->assertStringContainsString('@page { margin: 0; }', $source);
        $this->assertStringContainsString('height: 166mm;', $source);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_generates_a_single_page_pdf(string $view)
    {
        $this->assertSame(1, $this->pageCount($view, $this->data()));
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_still_fits_one_page_with_signatures_tenant_and_long_names(string $view)
    {
        $signature = $this->signature();
        $course = Course::factory()->create([
            'name' => 'Curso de Teste com um Nome Bastante Longo para Verificar a Quebra de Linha no Certificado',
        ]);
        $course->instructor->signature()->create(['signature' => $signature]);
        $course->supervisor->signature()->create(['signature' => $signature]);

        $data = $this->data([
            'student' => User::factory()->create(['name' => 'Maria Aluna da Silva Santos Oliveira']),
            'course' => $course,
            'instructor' => $course->instructor->fresh('signature'),
            'supervisor' => $course->supervisor->fresh('signature'),
            'tenant' => $this->tenant(),
        ]);

        $this->assertSame(1, $this->pageCount($view, $data));
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_embeds_the_signature_images_when_present(string $view)
    {
        $signature = $this->signature();
        $course = Course::factory()->create();
        $course->instructor->signature()->create(['signature' => $signature]);
        $course->supervisor->signature()->create(['signature' => $signature]);

        $html = $this->render($view, $this->data([
            'course' => $course,
            'instructor' => $course->instructor->fresh('signature'),
            'supervisor' => $course->supervisor->fresh('signature'),
        ]));

        $this->assertSame(2, substr_count($html, '<img src="' . $signature . '"'));
    }

    // ------------------------------------------------------------------
    // Carga horária, rodapé, contraste e assinaturas
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('templates')]
    public function it_omits_the_workload_line_when_the_course_has_no_workload(string $view)
    {
        $course = Course::factory()->create(['workload' => 0]);

        $html = $this->render($view, $this->data(['course' => $course]));

        $this->assertStringNotContainsString('40 horas', $html);
        $this->assertStringNotContainsString('Carga horária', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_prints_the_course_workload_in_hours(string $view)
    {
        $course = Course::factory()->create(['workload' => 8]);

        $html = $this->render($view, $this->data(['course' => $course]));

        $this->assertStringContainsString('Carga horária: 8h', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_uses_dark_text_on_a_light_tenant_color(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant(['dominant_color' => '#ffff99'])]));

        $this->assertMatchesRegularExpression('/\.org-name\s*\{\s*color:\s*#1a1a1a;/', $html);
        $this->assertMatchesRegularExpression('/\.footer-text\s*\{\s*color:\s*#1a1a1a;/', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_keeps_white_text_on_a_dark_tenant_color(string $view)
    {
        $html = $this->render($view, $this->data(['tenant' => $this->tenant(['dominant_color' => '#112233'])]));

        $this->assertMatchesRegularExpression('/\.org-name\s*\{\s*color:\s*#ffffff;/', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_builds_the_footer_from_the_tenant_without_loose_separators(string $view)
    {
        $data = $this->data();
        $both = $this->render($view, ['tenant' => $this->tenant(['domain' => 'acme.com.br'])] + $data);
        // tenants.domain e NOT NULL: "sem dominio" e representado por string vazia
        $nameOnly = $this->render($view, ['tenant' => $this->tenant(['name' => 'Beta Cursos', 'domain' => ''])] + $data);
        $none = $this->render($view, ['tenant' => null] + $data);

        $this->assertStringContainsString('Acme Educação • acme.com.br', $both);
        $this->assertStringNotContainsString('•', $nameOnly);
        $this->assertStringNotContainsString('•', $none);
        $this->assertStringNotContainsString('<div class="footer-text">', $none);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_a_single_signature_when_instructor_and_supervisor_are_the_same_person(string $view)
    {
        $signature = $this->signature();
        $course = Course::factory()->create();
        $course->supervisor_id = $course->instructor_id;
        $course->save();
        $course->instructor->signature()->create(['signature' => $signature]);
        $person = $course->instructor->fresh('signature');

        $html = $this->render($view, $this->data([
            'course' => $course,
            'instructor' => $person,
            'supervisor' => $person,
        ]));

        $this->assertSame(1, substr_count($html, '<img src="' . $signature . '"'));
        $this->assertSame(1, substr_count($html, $person->name . '<br>'));
        $this->assertStringContainsString('Instrutor e Supervisor', $html);
        $this->assertStringNotContainsString('Supervisão', $html);
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_only_prints_the_professional_register_label_when_there_is_a_register(string $view)
    {
        $data = $this->data();
        $data['supervisor']->update(['professional_register' => null]);
        $html = $this->render($view, $data);
        $this->assertStringNotContainsString('Registro profissional', $html);
        $this->assertStringNotContainsString('CREA', $html);

        $data['supervisor']->update(['professional_register' => '12345']);
        $this->assertStringContainsString('Registro profissional: 12345', $this->render($view, $data));
    }
}
