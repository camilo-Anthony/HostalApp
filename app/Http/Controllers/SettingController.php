<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\AuditService;

class SettingController extends Controller
{
    public function __construct(private AuditService $audit) {}

    private function ensureDefaults()
    {
        if (Setting::count() < 5) {
            \Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'Database\Seeders\SettingSeeder']);
        }
    }

    public function business()
    {
        $this->ensureDefaults();
        $settings = Setting::where('group', 'business')->get()->groupBy('group');
        return view('settings.business', compact('settings'));
    }

    public function operations()
    {
        $this->ensureDefaults();
        $settings = Setting::where('group', 'operations')->get()->groupBy('group');
        $roomTypes = Setting::getRoomTypes();
        return view('settings.operations', compact('settings', 'roomTypes'));
    }

    /**
     * Agregar un nuevo tipo de habitación.
     */
    public function addRoomType(Request $request)
    {
        $data = $request->validate([
            'slug' => 'required|string|max:30|regex:/^[a-z0-9_]+$/',
            'label' => 'required|string|max:50',
        ]);

        $types = Setting::getRoomTypes();
        
        if (isset($types[$data['slug']])) {
            return back()->with('error', "El tipo '{$data['slug']}' ya existe.");
        }

        $types[$data['slug']] = $data['label'];
        Setting::setValue('room.types', $types);
        $this->audit->log('room_type_added', 'settings', null, null, $data);

        return back()->with('success', "Tipo '{$data['label']}' agregado correctamente.");
    }

    /**
     * Eliminar un tipo de habitación (solo si no está en uso).
     */
    public function removeRoomType(Request $request)
    {
        $data = $request->validate([
            'slug' => 'required|string',
        ]);

        $types = Setting::getRoomTypes();
        
        if (!isset($types[$data['slug']])) {
            return back()->with('error', 'El tipo no existe.');
        }

        // Proteger tipos en uso
        $inUse = \App\Models\Room::where('type', $data['slug'])->count();
        if ($inUse > 0) {
            return back()->with('error', "No se puede eliminar '{$types[$data['slug']]}': hay {$inUse} habitación(es) usando este tipo. Cambie el tipo de esas habitaciones primero.");
        }

        $label = $types[$data['slug']];
        unset($types[$data['slug']]);
        Setting::setValue('room.types', $types);
        $this->audit->log('room_type_removed', 'settings', null, ['slug' => $data['slug'], 'label' => $label], null);

        return back()->with('success', "Tipo '{$label}' eliminado correctamente.");
    }

    public function integrations()
    {
        $this->ensureDefaults();
        $settings = Setting::where('group', 'integrations')->get()->groupBy('group');
        return view('settings.integrations', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => 'required|array',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048'
        ]);

        $oldValues = [];
        $newValues = [];

        foreach ($data['settings'] as $key => $value) {
            // Protección Estricta: Proteger llaves maestras del sistema contra inyección
            if (in_array($key, ['api.global_token', 'business.logo'])) {
                continue;
            }

            $setting = Setting::where('key', $key)->first();
            
            // Laravel convierte los strings vacíos del formulario a null automáticamente.
            // La columna 'value' en la BD no acepta null, así que forzamos un string vacío.
            $valToSave = $value ?? '';

            if ($setting && $setting->value !== (string)$valToSave) {
                $oldValues[$key] = $setting->value;
                $newValues[$key] = $valToSave;
                
                $setting->update(['value' => $valToSave]);
            }
        }

        // Manejo del logo
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            
            // Borrar logo anterior si existe
            $setting = Setting::where('key', 'business.logo')->first();
            if ($setting && !empty($setting->value)) {
                $oldFile = str_replace('storage/', 'public/', $setting->value);
                \Illuminate\Support\Facades\Storage::delete($oldFile);
            }
            
            // Guardar nuevo logo con nombre limpio en el disco PUBLIC
            $filename = 'logo_' . time() . '.' . $logo->getClientOriginalExtension();
            $path = $logo->storeAs('business', $filename, 'public');
            $publicPath = 'storage/' . $path;
            
            if ($setting) {
                $oldValues['business.logo'] = $setting->value;
                $newValues['business.logo'] = $publicPath;
                $setting->update(['value' => $publicPath]);
            }
        }

        if (count($oldValues) > 0) {
            $this->audit->log('settings_updated', 'settings', null, $oldValues, $newValues);
        }

        return back()->with('success', 'Configuraciones actualizadas exitosamente.');
    }

    public function removeLogo()
    {
        $setting = Setting::where('key', 'business.logo')->first();
        if ($setting && !empty($setting->value)) {
            $this->audit->log('settings_updated', 'settings', null, ['business.logo' => $setting->value], ['business.logo' => '']);
            $setting->update(['value' => '']);
        }

        return back()->with('success', 'Logotipo eliminado exitosamente.');
    }

    public function generateApiToken()
    {
        $admin = \App\Models\User::where('role', 'admin')->first();
        if (!$admin) {
            return back()->with('error', 'No hay usuarios administradores para asignar el token.');
        }

        $admin->tokens()->where('name', 'api-global-token')->delete();
        $token = $admin->createToken('api-global-token')->plainTextToken;

        $setting = Setting::where('key', 'api.global_token')->first();
        if ($setting) {
            $setting->update(['value' => 'Activo (Gestionado por Sanctum)']);
        }

        $this->audit->log('api_token_regenerated', 'settings', null, ['api.global_token' => '***'], ['api.global_token' => '***']);

        return back()->with('success', 'Token API regenerado exitosamente. Cópielo AHORA, no se volverá a mostrar: ' . $token);
    }
}
