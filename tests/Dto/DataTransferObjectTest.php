<?php

declare(strict_types=1);

namespace Tests\Dto;

use Omegaalfa\Utils\Dto\DataTransferObject;
use PHPUnit\Framework\TestCase;
use TypeError;

final readonly class CreateUserData extends DataTransferObject
{
    public function __construct(
        public string $name,
        public string $email,
        public int $age,
    ) {
    }
}

final readonly class CredentialsData extends DataTransferObject
{
    public function __construct(
        private string $secret,
        public string $name,
    ) {
    }

    public function secret(): string
    {
        return $this->secret;
    }
}

final readonly class PartiallyInitializedData extends DataTransferObject
{
    /** @phpstan-ignore property.uninitializedReadonly */
    public string $optional;

    public function __construct(public string $value)
    {
    }
}

readonly class BaseAccountData extends DataTransferObject
{
    public function __construct(
        public string $name,
        protected string $token,
        private string $parentSecret,
    ) {
    }

    public function parentSecret(): string
    {
        return $this->parentSecret;
    }
}

final readonly class ChildAccountData extends BaseAccountData
{
}

final readonly class NonPromotedData extends DataTransferObject
{
    public string $name;

    public function __construct(string $name = 'default')
    {
        $this->name = $name;
    }
}

final readonly class DerivedPropertyData extends DataTransferObject
{
    public string $label;

    public function __construct(public string $name)
    {
        $this->label = strtoupper($name);
    }
}

final class DataTransferObjectTest extends TestCase
{
    public function testCreatesTypedDtoNormally(): void
    {
        $data = new CreateUserData(
            name: 'Wesley',
            email: 'wesley@example.com',
            age: 45,
        );

        self::assertSame('Wesley', $data->name);
        self::assertSame('wesley@example.com', $data->email);
        self::assertSame(45, $data->age);
    }

    public function testCreatesDtoFromAssociativeArray(): void
    {
        $data = CreateUserData::fromArray([
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'age' => 36,
        ]);

        self::assertInstanceOf(CreateUserData::class, $data);
        self::assertSame('Ada', $data->name);
    }

    public function testConvertsToArrayAndJson(): void
    {
        $data = new CreateUserData('Wesley', 'wesley@example.com', 45);
        $expected = [
            'name' => 'Wesley',
            'email' => 'wesley@example.com',
            'age' => 45,
        ];

        self::assertSame($expected, $data->toArray());
        self::assertSame($expected, $data->jsonSerialize());
        self::assertSame(
            '{"name":"Wesley","email":"wesley@example.com","age":45}',
            json_encode($data, JSON_THROW_ON_ERROR),
        );
    }

    public function testWithCreatesModifiedCopyWithoutChangingOriginal(): void
    {
        $original = new CreateUserData('Wesley', 'wesley@example.com', 45);
        $modified = $original->with(['age' => 46]);

        self::assertNotSame($original, $modified);
        self::assertSame(45, $original->age);
        self::assertSame(46, $modified->age);
        self::assertSame($original->name, $modified->name);
    }

    public function testIncludesPrivatePromotedProperties(): void
    {
        $data = new CredentialsData('s3cret', 'n');

        self::assertSame(['secret' => 's3cret', 'name' => 'n'], $data->toArray());
        self::assertSame(
            '{"secret":"s3cret","name":"n"}',
            json_encode($data, JSON_THROW_ON_ERROR),
        );

        $modified = $data->with(['name' => 'other']);
        self::assertSame('s3cret', $modified->secret());
        self::assertSame('other', $modified->name);
    }

    public function testSkipsDeclaredPropertiesThatHaveNotBeenInitialized(): void
    {
        self::assertSame(['value' => 'present'], (new PartiallyInitializedData('present'))->toArray());
    }

    public function testNativeConstructorEnforcesTypes(): void
    {
        $this->expectException(TypeError::class);

        $_ = CreateUserData::fromArray([
            'name' => 'Wesley',
            'email' => 'wesley@example.com',
            'age' => 'invalid',
        ]);
    }

    public function testNativeConstructorRejectsUnknownFields(): void
    {
        $this->expectException(\Error::class);

        $_ = CreateUserData::fromArray([
            'name' => 'Wesley',
            'email' => 'wesley@example.com',
            'age' => 45,
            'unknown' => true,
        ]);
    }

    public function testProtectedPropertiesAreIncludedInArrayAndJson(): void
    {
        $data = new BaseAccountData('Ada', 'TOKEN-EXAMPLE', 'SECRET-EXAMPLE');
        $expected = ['name' => 'Ada', 'token' => 'TOKEN-EXAMPLE', 'parentSecret' => 'SECRET-EXAMPLE'];

        self::assertSame($expected, $data->toArray());
        self::assertSame($expected, $data->jsonSerialize());
        self::assertSame(
            '{"name":"Ada","token":"TOKEN-EXAMPLE","parentSecret":"SECRET-EXAMPLE"}',
            json_encode($data, JSON_THROW_ON_ERROR),
        );
    }

    public function testInheritedPrivatePropertyIsNotReturnedByReflection(): void
    {
        $data = new ChildAccountData('Ada', 'TOKEN-EXAMPLE', 'SECRET-EXAMPLE');
        $expected = ['name' => 'Ada', 'token' => 'TOKEN-EXAMPLE'];

        self::assertSame('SECRET-EXAMPLE', $data->parentSecret());
        self::assertSame($expected, $data->toArray());
        self::assertSame($expected, $data->jsonSerialize());
    }

    public function testWithOnChildCannotReconstructMissingPrivateConstructorArgument(): void
    {
        $data = new ChildAccountData('Ada', 'TOKEN-EXAMPLE', 'SECRET-EXAMPLE');

        $this->expectException(\ArgumentCountError::class);

        $data->with(['name' => 'Grace']);
    }

    public function testWithRejectsUnknownFieldsUsingNativeError(): void
    {
        $data = new CreateUserData('Ada', 'ada@example.com', 36);

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Unknown named parameter $unknown');

        $data->with(['unknown' => true]);
    }

    public function testNonPromotedPropertiesMatchingConstructorParametersWork(): void
    {
        $original = NonPromotedData::fromArray([]);
        $modified = $original->with(['name' => 'Ada']);

        self::assertSame(['name' => 'default'], $original->toArray());
        self::assertSame(['name' => 'Ada'], $modified->toArray());
        self::assertNotSame($original, $modified);
    }

    public function testDerivedPropertyIsExportedButCannotBePassedBackToConstructor(): void
    {
        $data = new DerivedPropertyData('Ada');

        self::assertSame(['label' => 'ADA', 'name' => 'Ada'], $data->toArray());
        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Unknown named parameter $label');

        $data->with(['name' => 'Grace']);
    }

    public function testMissingRequiredConstructorParameterUsesNativeException(): void
    {
        $this->expectException(\ArgumentCountError::class);

        $_ = CreateUserData::fromArray(['name' => 'Ada', 'email' => 'ada@example.com']);
    }

    public function testWithPreservesUninitializedState(): void
    {
        $original = new PartiallyInitializedData('before');
        $modified = $original->with(['value' => 'after']);

        self::assertSame(['value' => 'after'], $modified->jsonSerialize());
        self::assertFalse(isset($modified->optional));
        self::assertSame('before', $original->value);
    }

    public function testReadonlyPropertyCannotBeModifiedInPlace(): void
    {
        $data = new NonPromotedData('Ada');

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Cannot modify readonly property');

        $property = new \ReflectionProperty($data, 'name');
        $property->setValue($data, 'Grace');
    }

}
