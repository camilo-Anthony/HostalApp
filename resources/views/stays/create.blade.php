@extends('layouts.app')
@section('title', 'Nuevo Registro')
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('stays.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Estadías</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Nuevo Registro</span>
</div>
@endsection

@section('content')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('checkinForm', () => ({
            mode: '{{ old('rooms') || $errors->has('rooms') ? 'group' : 'individual' }}',
            groupRooms: [],
            
            docStatus: 'idle',
            docMessage: '',
            guestName: '{{ old('guest_name') }}',
            guestDni: '{{ old('guest_dni') }}',
            
            availableRooms: @json($availableRooms),
            roomTypes: @json($roomTypes),
            isSearchingRooms: false,
            totalNightsCalculated: 1,
            individualPrice: '{{ old('price_per_night', $selectedRoom ? $selectedRoom->price_per_night : '') }}',
            paymentAmount: '{{ old('payment_amount') }}',
            
            init() {
                this.recalcNights();
            },
            
            /** Consulta al backend las noches operativas (SSOT en PHP) */
            async recalcNights() {
                const checkIn  = document.getElementById('check_in_at')?.value;
                const checkOut = document.getElementById('estimated_checkout_at')?.value;
                const result = await Hostal.calculateNights(checkIn, checkOut);
                this.totalNightsCalculated = result.nights;
            },
            
            get totalGroupPricePerNight() {
                return this.groupRooms.reduce((sum, room) => sum + parseFloat(room.price || 0), 0);
            },
            
            async updateAvailability() {
                const from = document.getElementById('check_in_at').value;
                const to = document.getElementById('estimated_checkout_at').value;
                if(!from || !to) return;
                
                this.isSearchingRooms = true;
                try {
                    const res = await fetch(`/api/rooms/availability?from=${from}&to=${to}`);
                    if (res.ok) {
                        this.availableRooms = await res.json();
                    }
                } catch(e) {
                    console.error(e);
                }
                this.isSearchingRooms = false;
            },
            
            /** Consulta al backend el checkout sugerido (SSOT en PHP) */
            async handleCheckInChange() {
                const fromInput = document.getElementById('check_in_at').value;
                if (fromInput) {
                    const suggested = await Hostal.suggestCheckout(fromInput);
                    if (suggested) {
                        document.getElementById('estimated_checkout_at').value = suggested;
                    }
                }
                this.updateAvailability();
                this.recalcNights();
            },
            
            addRoom() {
                const selectEl = this.$refs.roomSelector;
                if(!selectEl.value) return;
                const option = selectEl.options[selectEl.selectedIndex];
                const id = option.value;
                const price = parseFloat(option.dataset.price || 0);
                const name = option.dataset.name;
                
                if(this.groupRooms.find(r => r.id == id)) {
                    alert('Esta habitación ya fue añadida.');
                    return;
                }
                this.groupRooms.push({ id, name, price });
                selectEl.selectedIndex = 0;
            },
            
            removeRoom(index) {
                this.groupRooms.splice(index, 1);
            },
            
            async searchDocument() {
                let cleanDoc = this.guestDni.replace(/\D/g, '');
                this.guestDni = cleanDoc;

                if (cleanDoc.length !== 8 && cleanDoc.length !== 11) {
                    this.docStatus = 'error';
                    this.docMessage = 'Requiere 8 (DNI) o 11 (RUC) dígitos.';
                    return;
                }
                
                this.docStatus = 'loading';
                this.docMessage = 'Buscando en servidor...';
                
                const type = cleanDoc.length === 8 ? 'dni' : 'ruc';
                
                try {
                    const res = await fetch(`/search-document/${type}/${cleanDoc}`);
                    const data = await res.json();
                    
                    if (res.ok && data.success) {
                        this.guestName = data.name;
                        this.docStatus = 'success';
                        this.docMessage = '✓ Encontrado Oficialmente';
                    } else {
                        this.docStatus = 'error';
                        this.docMessage = 'Error: ' + (data.message || 'No encontrado');
                    }
                } catch(err) {
                    this.docStatus = 'error';
                    this.docMessage = 'Error de servidor.';
                }
            },
            
            init() {
                @if(old('rooms'))
                    @foreach(old('rooms') as $rData)
                        @php $rModel = \App\Models\Room::find($rData['id']) @endphp
                        @if($rModel)
                            this.groupRooms.push({
                                id: '{{ $rModel->id }}',
                                name: '{{ $rModel->number }}',
                                price: '{{ $rData['price_per_night'] ?? $rModel->price_per_night }}'
                            });
                        @endif
                    @endforeach
                @elseif($selectedRoom && (old('rooms') || $errors->has('rooms')))
                     this.groupRooms.push({
                         id: '{{ $selectedRoom->id }}',
                         name: '{{ $selectedRoom->number }}',
                         price: '{{ $selectedRoom->price_per_night }}'
                     });
                @endif
            }
        }));
    });
</script>

<div class="max-w-4xl mx-auto" x-data="checkinForm">
    <form action="{{ route('stays.store') }}" method="POST">
        @csrf
        <input type="hidden" name="mode" :value="mode">

        {{-- Modo Selector --}}
        <div class="flex gap-2 p-1.5 bg-hostal-bg rounded-lg w-full max-w-sm mx-auto border border-hostal-border mb-8">
            <button type="button" @click="mode = 'individual'" 
                    class="flex-1 py-1.5 text-xs font-semibold rounded-md transition-all duration-300"
                    :class="mode === 'individual' ? 'bg-hostal-primary text-white ' : 'text-hostal-muted hover:text-hostal-text'">
                Individual
            </button>
            <button type="button" @click="mode = 'group'" 
                    class="flex-1 py-1.5 text-xs font-semibold rounded-md transition-all duration-300"
                    :class="mode === 'group' ? 'bg-hostal-primary text-white ' : 'text-hostal-muted hover:text-hostal-text'">
                Grupal (Varias Hab.)
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            {{-- Columna 1: Habitación y Fechas --}}
            <div class="flex flex-col gap-6">
                {{-- Bloque Fechas --}}
                <x-card title="Estadía Programada" class="border-hostal-primary/30">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="check_in_at" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5 flex justify-between">
                                <span>Entrada</span>
                                <span x-show="isSearchingRooms" class="text-hostal-primary text-[10px] animate-pulse">Actualizando...</span>
                            </label>
                            <input type="datetime-local" id="check_in_at" name="check_in_at" value="{{ old('check_in_at', $checkIn) }}" min="{{ now()->subHours(12)->format('Y-m-d\TH:i') }}" required @change="handleCheckInChange()"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text text-sm focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                        </div>
                        <div>
                            <label for="estimated_checkout_at" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5 flex justify-between">
                                <span>Salida Est.</span>
                                <span x-show="isSearchingRooms" class="text-hostal-primary text-[10px] animate-pulse">Actualizando...</span>
                            </label>
                            <input type="datetime-local" id="estimated_checkout_at" name="estimated_checkout_at" value="{{ old('estimated_checkout_at', $checkOut) }}" min="{{ now()->format('Y-m-d\TH:i') }}" required @change="updateAvailability(); recalcNights()"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text text-sm focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                        </div>
                    </div>
                </x-card>

                {{-- Bloque Habitación --}}
                <x-card title="Asignación">
                    {{-- Mode: Individual --}}
                    <div x-show="mode === 'individual'" x-transition x-cloak>
                        <div class="space-y-4">
                            <div>
                                <label for="room_id" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Habitación</label>
                                <div class="relative">
                                    <select id="room_id" name="room_id" :required="mode === 'individual'" :disabled="mode !== 'individual'"
                                            class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text appearance-none focus:outline-none focus:ring-2 focus:ring-hostal-primary/50"
                                            x-on:change="individualPrice = $event.target.options[$event.target.selectedIndex].dataset.price || ''">
                                        <option value="">-- Seleccionar --</option>
                                        <template x-for="room in availableRooms" :key="room.id">
                                            <option :value="room.id" :data-price="room.price_per_night" :disabled="room.status === 'cleaning'" :selected="{{ $selectedRoom ? 'room.id == ' . $selectedRoom->id : 'false' }}">
                                                <span x-text="room.number + ' - ' + (roomTypes[room.type] || room.type) + ' (S/ ' + parseFloat(room.price_per_night).toFixed(2) + ')' + (room.status === 'cleaning' ? ' [EN LIMPIEZA]' : '')"></span>
                                            </option>
                                        </template>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-hostal-muted"><i data-lucide="chevron-down" class="w-4 h-4"></i></div>
                                </div>
                                @error('room_id') <p class="text-hostal-danger text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="price_per_night" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Acuerdo por Noche (S/)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-hostal-muted">S/</span>
                                    <input type="number" step="0.01" id="price_per_night" name="price_per_night" x-model="individualPrice" :required="mode === 'individual'" :disabled="mode !== 'individual'"
                                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg pl-10 pr-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                                </div>
                            </div>
                            
                            <!-- Suma Total Individual -->
                            <div x-show="individualPrice > 0" class="flex flex-col gap-1 py-3 px-3 mt-4 border border-hostal-border bg-hostal-surface rounded-lg shadow-sm" x-cloak>
                                <div class="flex justify-between items-center pb-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-hostal-success uppercase tracking-wider">TOTAL ESTIMADO</span>
                                        <span class="text-[10px] bg-hostal-bg px-1.5 py-0.5 rounded text-hostal-muted border border-hostal-border" x-text="totalNightsCalculated + (totalNightsCalculated === 1 ? ' noche' : ' noches')"></span>
                                    </div>
                                    <span class="text-base font-black text-hostal-success" x-text="'S/ ' + (parseFloat(individualPrice) * totalNightsCalculated).toFixed(2)"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Mode: Group --}}
                    <div x-show="mode === 'group'" x-transition x-cloak>
                        <div class="flex gap-2 items-end mb-4">
                            <div class="flex-1">
                                <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Añadir Habitación</label>
                                <div class="relative">
                                    <select x-ref="roomSelector" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none">
                                        <option value="">-- Seleccionar --</option>
                                        <template x-for="room in availableRooms" :key="room.id">
                                            <option :value="room.id" :data-price="room.price_per_night" :data-name="room.number" :disabled="room.status === 'cleaning'">
                                                <span x-text="room.number + ' - ' + (roomTypes[room.type] || room.type) + ' (S/ ' + parseFloat(room.price_per_night).toFixed(2) + ')' + (room.status === 'cleaning' ? ' [EN LIMPIEZA]' : '')"></span>
                                            </option>
                                        </template>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-4 h-4"></i></div>
                                </div>
                            </div>
                            <x-button type="button" variant="secondary" @click="addRoom()" class="!px-3 !py-2 h-[38px]">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                            </x-button>
                        </div>
                        
                        <div class="space-y-2">
                            <template x-for="(room, index) in groupRooms" :key="index">
                                <div class="flex gap-3 items-center bg-hostal-surface border border-hostal-border p-2.5 rounded-lg">
                                    <div class="flex-1 flex items-center gap-2">
                                        <div class="w-7 h-7 rounded bg-hostal-surface border border-hostal-border flex items-center justify-center">
                                            <i data-lucide="key" class="w-3.5 h-3.5 text-hostal-muted"></i>
                                        </div>
                                        <span class="text-sm font-bold text-hostal-text px-1" x-text="room.name"></span>
                                        <input type="hidden" :name="`rooms[${index}][id]`" :value="room.id" :disabled="mode !== 'group'">
                                    </div>
                                    <div class="w-24 relative">
                                        <span class="absolute inset-y-0 left-0 flex items-center pl-2 text-hostal-muted text-xs">S/</span>
                                        <input type="number" step="0.01" :name="`rooms[${index}][price_per_night]`" x-model="room.price" required :disabled="mode !== 'group'"
                                               class="w-full bg-hostal-bg border border-hostal-border rounded px-2 pl-6 py-1 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                                    </div>
                                    <button type="button" @click="removeRoom(index)" class="w-8 h-8 flex items-center justify-center text-hostal-muted hover:text-hostal-danger transition-colors">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </template>
                            <div x-show="groupRooms.length === 0" class="text-xs text-hostal-muted text-center py-4 bg-hostal-bg rounded-lg border border-hostal-border border-dashed">
                                Añade habitaciones para registro grupal.
                            </div>
                            
                            <!-- Suma Total -->
                            <div x-show="groupRooms.length > 0" class="flex flex-col gap-1 py-3 px-2 mt-2 border-t border-hostal-border" x-cloak>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-bold text-hostal-muted uppercase tracking-wider">Total por Noche:</span>
                                    <span class="text-sm font-semibold text-hostal-text" x-text="'S/ ' + totalGroupPricePerNight.toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between items-center pt-1 mt-1 border-t border-hostal-border border-dashed">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-hostal-success uppercase tracking-wider">TOTAL ESTIMADO:</span>
                                        <span class="text-[10px] bg-hostal-bg px-1.5 py-0.5 rounded text-hostal-muted border border-hostal-border" x-text="totalNightsCalculated + (totalNightsCalculated === 1 ? ' noche' : ' noches')"></span>
                                    </div>
                                    <span class="text-base font-black text-hostal-success" x-text="'S/ ' + (totalGroupPricePerNight * totalNightsCalculated).toFixed(2)"></span>
                                </div>
                            </div>
                        </div>
                        @error('rooms') <p class="text-hostal-danger text-xs mt-2">{{ $message }}</p> @enderror
                    </div>
                </x-card>
            </div>

            {{-- Columna 2: Titular y Pagos --}}
            <div class="flex flex-col gap-6">
                {{-- Bloque Datos del Huésped Titular --}}
                <x-card title="Huésped Titular" class="border-hostal-primary/30">
                    <div class="space-y-4">
                        <div>
                            <label for="guest_dni" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">DNI / RUC</label>
                            <div class="flex gap-2">
                                <input type="text" id="guest_dni" name="guest_dni" x-model="guestDni" required maxlength="11" placeholder="Ej: 4602..."
                                       @input="docStatus = 'idle'; docMessage = ''; guestDni = $event.target.value.replace(/\D/g, '')"
                                       class="flex-1 bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                                <x-button type="button" variant="primary" @click="searchDocument()" class="!px-4">
                                    <i data-lucide="search" class="w-4 h-4" x-show="docStatus !== 'loading'"></i>
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="docStatus === 'loading'" x-cloak></i>
                                </x-button>
                            </div>
                            <p class="text-xs font-semibold mt-1" 
                               :class="{
                                   'text-hostal-info': docStatus === 'loading',
                                   'text-hostal-success': docStatus === 'success',
                                   'text-hostal-danger': docStatus === 'error',
                                   'text-transparent': docStatus === 'idle'
                               }" x-text="docMessage || '.'"></p>
                        </div>
                        
                        <div>
                            <label for="guest_name" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nombre / Razón Social</label>
                            <input type="text" id="guest_name" name="guest_name" x-model="guestName" required
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50 transition-colors"
                                   :class="{'bg-hostal-success-soft border-hostal-success': docStatus === 'success'}">
                        </div>

                        <div>
                            <label for="guest_phone" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Teléfono (Opcional)</label>
                            <input type="text" id="guest_phone" name="guest_phone" value="{{ old('guest_phone') }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                        </div>
                    </div>
                </x-card>

                {{-- Opcionales (Pago y Obs) --}}
                <x-card title="Garantía / Adelanto (Opcional)">
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="col-span-2 sm:col-span-1">
                            <label for="payment_amount" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" step="0.01" id="payment_amount" name="payment_amount" x-model="paymentAmount"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <label for="payment_method" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                            <div class="relative">
                                <select id="payment_method" name="payment_method" :required="parseFloat(paymentAmount) > 0" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none">
                                    <option value="" disabled selected>-- Seleccione --</option>
                                    <option value="cash">Efectivo Físico</option>
                                    <option value="transfer">Transf. / Yape</option>
                                    <option value="card">Tarjeta POS</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-4 h-4"></i></div>
                            </div>
                        </div>
                        <div class="col-span-2">
                            <label for="payment_reference" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">N° Referencia</label>
                            <input type="text" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" placeholder="Ej: OP 123456"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
                        </div>
                    </div>

                    <div>
                        <label for="observations" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Observaciones</label>
                        <textarea id="observations" name="observations" rows="2" 
                                  class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">{{ old('observations') }}</textarea>
                    </div>
                </x-card>
                
                {{-- Submit Button Float --}}
                <div class="mt-2">
                    <x-button type="submit" variant="primary" class="w-full py-4   text-sm font-black tracking-wide" icon="check">
                        CONFIRMAR ESTADÍA
                    </x-button>
                </div>
            </div>

        </div>
    </form>
</div>
@endsection
