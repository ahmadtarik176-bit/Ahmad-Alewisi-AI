<?php

namespace Tests\Unit;

use App\Support\ChatResponseText;
use PHPUnit\Framework\TestCase;

class ChatResponseTextTest extends TestCase
{
    public function test_it_removes_only_the_leading_developer_attribution(): void
    {
        $signature = "— Eng. Ahmad Alewisi";
        $this->assertSame("Hello.\n\n".$signature, ChatResponseText::withoutIntroAttribution(
            "Developed by Eng. Ahmad Tarik Alewisi\n\nHello.\n\n".$signature
        ));
        $this->assertSame("Hello. Developed by Eng. Ahmad Tarik Alewisi", ChatResponseText::withoutIntroAttribution(
            "Hello. Developed by Eng. Ahmad Tarik Alewisi"
        ));
    }
}
