<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use SimpleXMLElement;

class CheckCrapScore extends Command
{
    /**
     * @var string
     */
    protected $signature = 'crap:check
        {--clover=build/clover.xml : Path to a Clover coverage report}
        {--threshold=5 : Maximum allowed CRAP score per method}';

    /**
     * @var string
     */
    protected $description = 'Fail if any covered method has a CRAP score above the threshold';

    public function handle(): int
    {
        $cloverPath = (string) $this->option('clover');
        $threshold = (float) $this->option('threshold');

        if (! is_file($cloverPath)) {
            $this->error("Clover report not found at [{$cloverPath}].");
            $this->line("Generate it with coverage enabled, e.g.\n  herd coverage ./vendor/bin/pest --coverage-clover={$cloverPath}");

            return self::FAILURE;
        }

        $violations = $this->violationsFromClover((string) file_get_contents($cloverPath), $threshold);

        if ($violations === []) {
            $this->info("All methods are within the CRAP threshold of {$threshold}.");

            return self::SUCCESS;
        }

        $this->error("These methods exceed the CRAP threshold of {$threshold}:");
        $this->table(['Method', 'Complexity', 'CRAP'], $this->tableRows($violations));

        return self::FAILURE;
    }

    /**
     * @param  list<array{method: string, complexity: int, crap: float}>  $violations
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function tableRows(array $violations): array
    {
        return array_map(static fn (array $v): array => [
            $v['method'],
            (string) $v['complexity'],
            number_format($v['crap'], 2),
        ], $violations);
    }

    /**
     * @return list<array{method: string, complexity: int, crap: float}>
     */
    private function violationsFromClover(string $cloverXml, float $threshold): array
    {
        $xml = new SimpleXMLElement($cloverXml);
        $violations = [];

        foreach ($xml->xpath('//file') as $file) {
            $shortName = basename((string) $file['name']);

            foreach ($file->line as $line) {
                if ((string) $line['type'] !== 'method') {
                    continue;
                }

                $crap = (float) $line['crap'];

                if ($crap > $threshold) {
                    $violations[] = [
                        'method' => $shortName.'::'.((string) $line['name']),
                        'complexity' => (int) $line['complexity'],
                        'crap' => $crap,
                    ];
                }
            }
        }

        return $violations;
    }
}
