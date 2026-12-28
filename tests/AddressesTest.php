<?php
namespace Tests;

use GuzzleHttp\Psr7\Response;

class AddressesTest extends SdkTestCase
{
    /**
     * @dataProvider calls
     */
    public function testAsksForTheRightAddress(callable $call, $request, array $input = [])
    {
        $call($this->api(new Response(200, [], '{}')));

        self::assertSame($request, $this->lastRequest());
        self::assertSame($input, $this->lastInput() ?? []);
    }

    public static function calls()
    {
        return [
            'token of a person' => [
                function ($api) { $api->customer(1)->oauthGrantInternal(['role_owner']); },
                'POST /api/1.0/customer/1/oauth/grant/internal',
                ['scope' => 'role_owner'],
            ],
            'search' => [
                function ($api) { $api->customer()->searchByEmail('a@example.com'); },
                'GET /api/1.0/customer/email',
                ['email' => 'a@example.com'],
            ],
            'sign-in link' => [
                function ($api) { $api->customer(4)->autologin()->create(['expire' => 30]); },
                'POST /api/1.0/customer/4/autologin',
                ['expire' => 30],
            ],
            'new address' => [
                function ($api) { $api->customer(4)->email()->create('a@example.com', ['confirmed' => true]); },
                'POST /api/1.0/customer/4/email',
                ['value' => 'a@example.com', 'confirmed' => true],
            ],
            'default address' => [
                function ($api) { $api->customer(4)->email(7)->makeDefault(); },
                'PUT /api/1.0/customer/4/email/7/default',
            ],
            'unread tickets' => [
                function ($api) { $api->ticket()->all(['unread' => true, 'spam' => false, 'archived' => false]); },
                'GET /api/1.0/ticket',
                ['archived' => false, 'spam' => false, 'unread' => true],
            ],
            'unread messages' => [
                function ($api) { $api->stats()->unreadMessages(4); },
                'GET /api/1.0/stats/unreadMessages/4',
            ],
            'tags of a customer' => [
                function ($api) { $api->customer(4)->syncTags(['a', 'b']); },
                'PUT /api/1.0/customer/4/tags',
                ['tags' => ['a', 'b']],
            ],
            'tags of a colleague' => [
                function ($api) { $api->staff(4)->syncTags(['a']); },
                'PUT /api/1.0/staff/4/tags',
                ['tags' => ['a']],
            ],
            'tags of a ticket' => [
                function ($api) { $api->ticket(4)->syncTags(['a']); },
                'PUT /api/1.0/ticket/4/tags',
                ['tags' => ['a']],
            ],
            'several customers' => [
                function ($api) { $api->customer()->mass('archive', [4, 5]); },
                'PUT /api/1.0/customer/mass',
                ['action' => 'archive', 'ids' => [4, 5], 'data' => []],
            ],
            'several colleagues' => [
                function ($api) { $api->staff()->mass('mass', [1, 2], ['tags_add' => ['a'], 'departments_remove' => [3]]); },
                'PUT /api/1.0/staff/mass',
                ['action' => 'mass', 'ids' => [1, 2], 'data' => ['tags_add' => ['a'], 'departments_remove' => [3]]],
            ],
            'several tickets' => [
                function ($api) { $api->ticket()->mass('mass', [1], ['status' => 10, 'staff_add' => [2]]); },
                'PUT /api/1.0/ticket/mass',
                ['action' => 'mass', 'ids' => [1], 'data' => ['status' => 10, 'staff_add' => [2]]],
            ],
        ];
    }

    public function testSendsTheLogo()
    {
        $file = tempnam(sys_get_temp_dir(), 'logo') . '.png';
        file_put_contents($file, 'picture');
        $this->api(new Response(200, [], '{}'))->setting()->logo($file);
        unlink($file);

        self::assertSame('POST /api/1.0/setting/theme', $this->lastRequest());
        self::assertStringStartsWith(
            'data:image/png;base64,' . base64_encode('picture') . ',logo',
            $this->lastInput()['logo_img_s3key']
        );
    }
}
