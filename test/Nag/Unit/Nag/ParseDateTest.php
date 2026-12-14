<?php

use PHPUnit\Framework\TestCase;

class Nag_Unit_Nag_ParseDateTest extends TestCase
{
    public function testShortDateWithDueTime(): void
    {
        $timezone = date_default_timezone_get();
        $prefs = $GLOBALS['prefs'] ?? null;
        $language = $GLOBALS['language'] ?? null;
        $GLOBALS['language'] = 'en_US';
        $GLOBALS['prefs'] = $this->createStub(Horde_Prefs::class);
        $GLOBALS['prefs']->method('getValue')->willReturnMap([
            ['date_format_mini', 'short'],
            ['twentyFour', false],
        ]);

        try {
            date_default_timezone_set('America/Denver');
            $due = Nag::parseDate('12/8/26 09:00 am');
            $this->assertSame(strtotime('2026-12-08 09:00'), $due->timestamp());
            $start = Nag::parseDate('7/8/26', false);
            $this->assertSame(strtotime('2026-07-08'), $start->timestamp());
        } finally {
            date_default_timezone_set($timezone);
            $GLOBALS['prefs'] = $prefs;
            $GLOBALS['language'] = $language;
        }
    }
}
