<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Test\Integration\Controller\Index;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppIsolation(true)]
class IndexTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected const URI = 'llmentor/index/index';
    protected const FIXTURE_CONTENT = 'Fixture paragraph block';

    #[\Magento\TestFramework\Fixture\Config('llmentor/general/enabled', 1, 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Llmentor::Test/Integration/_files/template_with_content.php')]
    public function testItServesGeneratedContentAsPlainText(): void
    {
        $this->dispatch(self::URI);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString(self::FIXTURE_CONTENT, $this->getResponse()->getBody());
        $this->assertStringContainsString('text/plain', $this->getContentType());
    }

    #[\Magento\TestFramework\Fixture\Config('llmentor/general/enabled', 0, 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Llmentor::Test/Integration/_files/template_with_content.php')]
    public function testItReturnsNotFoundWhenModuleIsDisabled(): void
    {
        $this->dispatch(self::URI);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString(self::FIXTURE_CONTENT, $this->getResponse()->getBody());
    }

    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Llmentor::Test/Integration/_files/inactive_template_with_content.php')]
    public function testItDoesNotServeContentOfInactiveTemplate(): void
    {
        $this->dispatch(self::URI);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString(self::FIXTURE_CONTENT, $this->getResponse()->getBody());
    }

    protected function getContentType(): string
    {
        $header = $this->getResponse()->getHeader('Content-Type');

        $this->assertNotFalse($header, 'Response does not carry a Content-Type header.');

        return $header->getFieldValue();
    }
}
