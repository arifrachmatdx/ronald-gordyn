<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Support\Filament\NavigationGroups;
use App\Support\RoleAccess;
use BackedEnum;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class RoleResource extends ShieldRoleResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return NavigationGroups::AKSES;
    }

    public static function getNavigationLabel(): string
    {
        return 'Role';
    }

    public static function getModelLabel(): string
    {
        return 'Role';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Role';
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'roles';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        Section::make('Informasi Role')
                            ->description('Atur nama role, lalu pilih akses menu di bawah.')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Role')
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule): Unique => Utils::isTenancyEnabled()
                                            ? $rule->where(Utils::getTenantModelForeignKey(), Filament::getTenant()?->id)
                                            : $rule,
                                    )
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled(fn (?Model $record): bool => $record !== null
                                        && in_array($record->name, RoleAccess::PROTECTED_ROLE_NAMES, true))
                                    ->dehydrated()
                                    ->columnSpan(1),
                                TextInput::make('guard_name')
                                    ->label('Guard')
                                    ->default(Utils::getFilamentAuthGuard())
                                    ->nullable()
                                    ->maxLength(255)
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(false),
                                Select::make(config('permission.column_names.team_foreign_key'))
                                    ->label(__('filament-shield::filament-shield.field.team'))
                                    ->placeholder(__('filament-shield::filament-shield.field.team.placeholder'))
                                    ->default(Filament::getTenant()?->id)
                                    ->options(fn (): array => in_array(Utils::getTenantModel(), [null, '', '0'], true)
                                        ? []
                                        : Utils::getTenantModel()::pluck('name', 'id')->toArray())
                                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled())
                                    ->dehydrated(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                                static::getSelectAllFormComponent()
                                    ->label('Pilih semua akses')
                                    ->helperText('Aktifkan untuk memberi semua permission sekaligus.'),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                static::getShieldFormComponents(),
            ]);
    }

    public static function getShieldFormComponents(): \Filament\Schemas\Components\Component
    {
        return parent::getShieldFormComponents()
            ->extraAttributes(['class' => 'rg-role-permissions']);
    }

    public static function getResourceEntitiesSchema(): ?array
    {
        return collect(FilamentShield::getResources())
            ->sortBy(fn (array $entity): string => strtolower((string) FilamentShield::getLocalizedResourceLabel($entity['resourceFqcn'])))
            ->map(function (array $entity): Section {
                $sectionLabel = (string) FilamentShield::getLocalizedResourceLabel($entity['resourceFqcn']);
                $permissionCount = count($entity['permissions'] ?? []);

                return Section::make($sectionLabel)
                    ->description(new HtmlString(
                        '<span class="rg-role-perm-count">' . $permissionCount . ' permission</span>'
                    ))
                    ->compact()
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        static::getCheckBoxListComponentForResource($entity),
                    ])
                    ->columnSpan(static::shield()->getSectionColumnSpan());
            })
            ->values()
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    public static function canDelete(Model $record): bool
    {
        if (in_array($record->name, RoleAccess::PROTECTED_ROLE_NAMES, true)) {
            return false;
        }

        if ($record->name === 'super_admin') {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('name', '!=', 'super_admin');
    }

    public static function getEssentialsPlugin(): ?FilamentShieldPlugin
    {
        return FilamentShieldPlugin::get();
    }
}
