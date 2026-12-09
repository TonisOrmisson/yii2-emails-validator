<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Tests\Feature;

use Andmemasin\EmailsValidator\Filament\EmailsValidatorPlugin;
use Andmemasin\EmailsValidator\Tests\TestCase;
use Illuminate\View\ViewException;
use InvalidArgumentException;

final class EmailsValidatorComponentTest extends TestCase
{
    public function testBuildFreeComponentIsAccessibleAndUsesSafeTextRendering(): void
    {
        $javascriptPath = dirname(__DIR__, 2) . '/resources/ui/emails-validator.js';
        $stylesheetPath = dirname(__DIR__, 2) . '/resources/ui/emails-validator.css';

        self::assertFileExists($javascriptPath, 'The EmailsValidator component script is missing.');
        self::assertFileExists($stylesheetPath, 'The EmailsValidator component stylesheet is missing.');

        $javascript = (string) file_get_contents($javascriptPath);
        self::assertStringContainsString('customElements.define', $javascript);
        self::assertStringContainsString('emails-validator', $javascript);
        self::assertStringContainsString("method: 'POST'", $javascript);
        self::assertStringContainsString('csrf', strtolower($javascript));
        self::assertStringContainsString('textContent', $javascript);
        self::assertStringContainsString('aria-live', $javascript);
        self::assertStringNotContainsString('innerHTML', $javascript);
        self::assertStringNotContainsString('insertAdjacentHTML', $javascript);
        self::assertStringNotContainsString('import ', $javascript);
        self::assertStringNotContainsString('npm', strtolower($javascript));

        $stylesheet = (string) file_get_contents($stylesheetPath);
        self::assertStringContainsString(':focus-visible', $stylesheet);
        self::assertStringContainsString('color', $stylesheet);
    }

    public function testTheViewMountsTheConfiguredComponent(): void
    {
        $bladeView = dirname(__DIR__, 2) . '/resources/views/index.blade.php';
        self::assertFileExists($bladeView, 'The component view is missing.');

        $bladeSource = (string) file_get_contents($bladeView);
        self::assertStringContainsString('<emails-validator', $bladeSource);
        self::assertStringContainsString('api-base', $bladeSource);
        self::assertStringContainsString('csrf-token', $bladeSource);
        self::assertStringContainsString('asset-base', $bladeSource);
        self::assertStringContainsString('{{', $bladeSource);
        self::assertStringContainsString('apiBase', $bladeSource);
        self::assertStringContainsString('csrfToken', $bladeSource);
        self::assertStringContainsString('assetBase', $bladeSource);
    }

    public function testComponentInstancesUseUniqueControlIdsAndMatchingLabelTargets(): void
    {
        $javascript = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/ui/emails-validator.js');

        self::assertStringNotContainsString("'emails-validator-input'", $javascript);
        self::assertStringNotContainsString('`emails-validator-${name}`', $javascript);
        self::assertStringContainsString('this.instanceId', $javascript);
        self::assertStringContainsString('label.setAttribute(\'for\', this.textInput.id)', $javascript);
        self::assertStringContainsString('label.setAttribute(\'for\', input.id)', $javascript);
    }

    public function testBladeViewEscapesConfiguredValuesWhenRendered(): void
    {
        $output = $this->renderBlade([
            'apiBase' => 'https://example.test/?q="><script>alert(1)</script>',
            'csrfToken' => 'csrf"><script>alert(2)</script>',
            'assetBase' => 'https://cdn.example.test/assets',
        ]);

        self::assertStringContainsString('<emails-validator', $output);
        self::assertStringContainsString('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', $output);
        self::assertStringContainsString('csrf-token="csrf&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;"', $output);
        self::assertStringNotContainsString('<script>', $output);
    }

    public function testBladeViewRequiresEveryConfiguredValue(): void
    {
        foreach (['apiBase', 'csrfToken', 'assetBase'] as $missing) {
            $values = [
                'apiBase' => '/api/v1/email-validations',
                'csrfToken' => 'csrf-token',
                'assetBase' => '/assets/emails-validator',
            ];
            unset($values[$missing]);

            try {
                $this->renderBlade($values);
                self::fail("Blade rendering should reject missing {$missing}.");
            } catch (ViewException $exception) {
                self::assertInstanceOf(InvalidArgumentException::class, $exception->getPrevious());
                self::assertStringContainsString($missing, $exception->getMessage());
            }
        }
    }

    public function testBladeViewRejectsEmptyConfiguredValues(): void
    {
        foreach (['apiBase', 'csrfToken', 'assetBase'] as $empty) {
            $values = [
                'apiBase' => '/api/v1/email-validations',
                'csrfToken' => 'csrf-token',
                'assetBase' => '/assets/emails-validator',
            ];
            $values[$empty] = ' ';

            try {
                $this->renderBlade($values);
                self::fail("Blade rendering should reject an empty {$empty}.");
            } catch (ViewException $exception) {
                self::assertInstanceOf(InvalidArgumentException::class, $exception->getPrevious());
                self::assertStringContainsString($empty, $exception->getMessage());
            }
        }
    }

    public function testComponentSourceDirectlyCoversRequiredControlsAndSafeResultRendering(): void
    {
        $javascript = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/ui/emails-validator.js');

        foreach ([
            "document.createElement('form')",
            "document.createElement('textarea')",
            "input.type = 'checkbox'",
            "submit.type = 'submit'",
            "cell.setAttribute('scope', 'col')",
            'message.textContent = Object.values(errors)',
            'cell.textContent = typeof value',
        ] as $contract) {
            self::assertStringContainsString($contract, $javascript);
        }
    }

    public function testComponentMarksInvalidValidAndTrimmingResultsWithSafeTextNodes(): void
    {
        $javascriptPath = dirname(__DIR__, 2) . '/resources/ui/emails-validator.js';
        $stylesheetPath = dirname(__DIR__, 2) . '/resources/ui/emails-validator.css';
        $javascript = (string) file_get_contents($javascriptPath);
        $stylesheet = (string) file_get_contents($stylesheetPath);

        self::assertStringContainsString('classList', $javascript);
        self::assertStringContainsString('result.is_valid', $javascript);
        self::assertStringContainsString('result.needs_trimming', $javascript);
        foreach (["'error'", "'success'", "'warning'"] as $class) {
            self::assertStringContainsString($class, $javascript);
        }
        foreach (['.error', '.success', '.warning'] as $class) {
            self::assertStringContainsString($class, $stylesheet);
        }

        self::assertStringContainsString('textContent', $javascript);
        self::assertStringNotContainsString('innerHTML', $javascript);
        self::assertStringNotContainsString('insertAdjacentHTML', $javascript);
    }

    public function testTheViewPassesTheFlashMessagesOptionOnByDefault(): void
    {
        $values = ['apiBase' => '/api/v1/email-validations', 'csrfToken' => 'token', 'assetBase' => '/assets'];

        self::assertStringContainsString('display-flash-messages="1"', $this->renderBlade($values));
        self::assertStringContainsString('display-flash-messages="1"', $this->renderBlade($values + ['displayFlashMessages' => true]));
        self::assertStringContainsString('display-flash-messages="0"', $this->renderBlade($values + ['displayFlashMessages' => false]));
    }

    public function testThePluginOptionDecidesTheFlashMessages(): void
    {
        self::assertTrue(EmailsValidatorPlugin::make()->shouldDisplayFlashMessages());
        self::assertFalse(EmailsValidatorPlugin::make()->displayFlashMessages(false)->shouldDisplayFlashMessages());
    }

    public function testEveryComponentTextIsTranslatedByTheView(): void
    {
        $javascript = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/ui/emails-validator.js');
        // every capitalised string literal is a text, apart from the HTTP ones
        preg_match_all("/'([A-Z][^']*)'/", $javascript, $matches);
        $keys = array_values(array_unique(array_diff($matches[1], ['POST', 'Content-Type', 'X-CSRF-Token'])));
        self::assertCount(25, $keys);

        $catalog = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/lang/et.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->app->setLocale('et');
        $output = $this->renderBlade(['apiBase' => '/api', 'csrfToken' => 'token', 'assetBase' => '/assets']);
        self::assertSame(1, preg_match('/\smessages="([^"]*)"/', $output, $attribute));
        $messages = json_decode(html_entity_decode($attribute[1]), true, 512, JSON_THROW_ON_ERROR);

        foreach ($keys as $key) {
            self::assertArrayHasKey($key, $catalog, $key);
            self::assertSame($catalog[$key], $messages[$key] ?? null, $key);
        }
        self::assertSame('{count} e-posti aadressi ei läbinud kontrolli!', $messages['There were {count} e-mail addresses that failed validation!']);
    }

    public function testComponentRestoresTheOldPageLayout(): void
    {
        $javascript = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/ui/emails-validator.js');
        $stylesheet = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/ui/emails-validator.css');

        foreach ([
            // show/hide button on the input card, the input hidden after results and shown after errors
            "this.t('Show/hide')",
            "this.form.hidden = !show",
            "this.showInput(false)",
            "this.showInput(true)",
            // row number column
            "'#', 'E-mail address'",
            "String(index + 1)",
            // highlighted spaces
            "space.classList.add('space')",
            // the two messages, only with displayFlashMessages
            "getAttribute('display-flash-messages') !== '0'",
            "if (failed > 0)",
            "{count: total, duration: this.duration(milliseconds)}",
            // DNS and spoof columns only for the checks that ran
            "...(checks.dns ? [['DNS check passed?', 'is_valid_dns']] : [])",
            "...(checks.spoof ? [['Spoof check OK?', 'is_valid_spoof_check']] : [])",
            // the old page left the line "0" out
            ".filter((result) => result.address !== '0')",
        ] as $contract) {
            self::assertStringContainsString($contract, $javascript);
        }
        self::assertStringContainsString('.space', $stylesheet);
        self::assertStringContainsString('.alert', $stylesheet);
    }

    /** @param array<string, mixed> $values */
    private function renderBlade(array $values): string
    {
        return view('emailsvalidator::index', $values)->render();
    }
}
