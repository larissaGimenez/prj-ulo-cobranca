@extends('layouts.app')

@push('styles')
<style>
    /* Estilo para o dropdown customizado do Alpine para se parecer com o padrão do Phoenix */
    .alpine-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 1050;
        width: 100%;
        max-height: 280px;
        overflow-y: auto;
        background-color: var(--phoenix-body-bg, #ffffff);
        border: 1px solid var(--phoenix-border-color, #d8e2ef);
        border-radius: 0.5rem;
        margin-top: 4px;
        box-shadow: var(--phoenix-box-shadow-lg, 0 0.5rem 2rem rgba(0, 0, 0, 0.08));
    }
    .alpine-dropdown-item {
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
        cursor: pointer;
        border-bottom: 1px solid var(--phoenix-border-color-translucent, #f1f2f4);
        color: var(--phoenix-body-color, #31374a);
        transition: all 0.15s ease-in-out;
    }
    .alpine-dropdown-item:last-child {
        border-bottom: none;
    }
    .alpine-dropdown-item:hover {
        background-color: var(--phoenix-primary, #3874ff);
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
    <nav class="mb-3" aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="#">Operações</a></li>
        </ol>
    </nav>

    <div x-data="negotiationForm()">
        <div class="mb-4">
            <h1>Novo Acordo</h1>
            <p>Crie um novo acordo para o cliente.</p>
        </div>

        <form action="{{ route('negotiations.store') }}" method="POST">
            @csrf

            <div class="row mb-3">
                <div class="col-6">
                    <div class="form-floating position-relative" @click.outside="showDropdown = false">
                        <input type="hidden" name="operation_id" :value="selectedOperation ? selectedOperation.id : ''">
                        
                        <input type="text" 
                               class="form-control" 
                               id="search_cliente" 
                               placeholder="Busque o nome do cliente..." 
                               autocomplete="off"
                               x-model.debounce.350ms="searchQuery"
                               @focus="if(searchQuery.length >= 3) showDropdown = true">
                        <label for="search_cliente">Cliente (Digite para procurar)</label>

                        <div x-show="showDropdown" class="alpine-dropdown" x-transition.opacity style="display: none;" @scroll="handleScroll($event)">
                            <template x-for="op in operations" :key="op.id">
                                <div class="alpine-dropdown-item" @click="selectClient(op)" x-text="op.text"></div>
                            </template>

                            <div x-show="isSearching" class="p-2 text-center text-primary fs-9 fw-bold">
                                <span class="spinner-border spinner-border-sm me-2" role="status"></span>Carregando...
                            </div>
                            <div x-show="!isSearching && operations.length === 0 && searchQuery.length >= 3" class="p-2 text-center text-muted fs-9">
                                Nenhum cliente encontrado.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6">
                    <div class="form-floating">
                        <select name="details[tipo_acordo]" id="tipo_acordo" class="form-select">
                            <option value="">Selecione o tipo de acordo</option>
                            <option value="À vista">À Vista</option>
                            <option value="Parcelado">Parcelado</option>
                            <option value="Prorrogação">Prorrogação</option>
                        </select>
                        <label for="tipo_acordo">Tipo de Acordo</label>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="form-floating col-6">
                    <input class="form-control text-end" name="details[valor_proposta]" id="valor_proposta" type="text" placeholder="Valor Proposta" @input="applyMoneyMask" />
                    <label for="valor_proposta" class="ms-3">Valor Proposta</label>
                </div>
                <div class="form-floating col-6">
                    <input class="form-control text-end" name="details[valor_entrada]" id="valor_entrada" type="text" placeholder="Valor Entrada" @input="applyMoneyMask" />
                    <label for="valor_entrada" class="ms-3">Valor Entrada</label>
                </div>
            </div>

            <div class="row mb-3">
                <div class="form-floating col-6">
                    <select name="status" id="status" class="form-select">
                        <option selected="">Selecione o status</option>
                        <option value="em andamento">Em Andamento</option>
                        <option value="quitado">Quitado</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                    <label for="status" class="ms-3">Status</label>
                </div>
                <div class="form-floating col-6">
                    <input class="form-control" name="details[numero_parcelas]" id="numero_parcelas" type="number" min="1" placeholder="Número de Parcelas" x-model="numeroParcelas" />
                    <label for="numero_parcelas" class="ms-3">Número de Parcelas</label>
                </div>
            </div>

            <div x-show="numeroParcelas > 0" class="mb-4" x-transition style="display: none;">
                <h5 class="mb-3 text-body-highlight"><span class="fas fa-list-ol me-2"></span>Detalhamento das Parcelas</h5>
                <div class="row g-2">
                    <template x-for="i in (Number(numeroParcelas) || 0)" :key="i">
                        <div class="col-md-3 mb-2">
                            <div class="card border border-200 shadow-none">
                                <div class="card-body p-2">
                                    <label class="form-label fs-10 text-uppercase fw-bold mb-1" x-text="'Parcela ' + i"></label>
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text">R$</span>
                                        <input type="text" :name="'details[parcelas][' + i + '][valor]'" class="form-control text-end" placeholder="0,00" @input="applyMoneyMask">
                                    </div>
                                    <input type="date" :name="'details[parcelas][' + i + '][vencimento]'" class="form-control form-control-sm">
                                    <input type="hidden" :name="'details[parcelas][' + i + '][id]'" :value="i">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="row mb-3">
                <div class="form-floating col-12">
                    <textarea class="form-control" name="details[observacoes]" placeholder="Descrição da negociação" id="observacoes" style="height: 100px"></textarea>
                    <label for="observacoes" class="ms-3">Observações/Detalhes</label>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end mb-3">
                <a href="{{ route('negotiations.index') }}" class="btn btn-phoenix-danger me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary">Salvar Negociação</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('negotiationForm', () => ({
        // Estado da Busca
        searchQuery: '',
        selectedOperation: null,
        operations: [],
        isSearching: false,
        showDropdown: false,
        page: 1,
        hasMore: false,
        abortController: null,

        // Estado das Parcelas
        numeroParcelas: '',

        init() {
            @if(isset($selectedOperation) && $selectedOperation)
                this.selectedOperation = {
                    id: '{{ $selectedOperation->id }}',
                    text: '{{ $selectedOperation->cliente->nome ?? "Operação #".$selectedOperation->id }}'
                };
                this.searchQuery = this.selectedOperation.text;
            @endif

            // Correção: Retornamos ao $watch. Ele aguarda o debounce do x-model resolver
            // garantindo que searchQuery tenha sempre o valor correto antes de disparar a busca.
            this.$watch('searchQuery', (value) => {
                if (this.selectedOperation && value !== this.selectedOperation.text) {
                    this.selectedOperation = null;
                }

                if (value.length >= 3 && !this.selectedOperation) {
                    this.page = 1;
                    this.fetchOperations(false);
                } else if (value.length < 3) {
                    this.operations = [];
                    this.showDropdown = false;
                }
            });
        },

        async fetchOperations(append = false) {
            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            this.isSearching = true;
            this.showDropdown = true;

            try {
                const url = `{{ route('negotiations.search_operations') }}?q=${encodeURIComponent(this.searchQuery)}&page=${this.page}`;
                const response = await fetch(url, {
                    signal: this.abortController.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });

                if (!response.ok) throw new Error('Falha na requisição');
                const data = await response.json();

                if (append) {
                    this.operations = [...this.operations, ...data.results];
                } else {
                    this.operations = data.results;
                }

                this.hasMore = !!data.hasMore;
            } catch (error) {
                if (error.name !== 'AbortError') console.error('Erro na busca:', error);
            } finally {
                this.isSearching = false;
            }
        },

        selectClient(op) {
            this.selectedOperation = op;
            this.searchQuery = op.text; 
            this.showDropdown = false;  
        },

        handleScroll(event) {
            const { scrollTop, scrollHeight, clientHeight } = event.target;
            if (scrollTop + clientHeight >= scrollHeight - 50 && !this.isSearching && this.hasMore) {
                this.page++;
                this.fetchOperations(true);
            }
        },

        applyMoneyMask(event) {
            let value = event.target.value.replace(/\D/g, '');
            if (value.length > 8) value = value.slice(0, 8); 
            if (value === '') { 
                event.target.value = ''; 
                return; 
            }
            event.target.value = (parseFloat(value) / 100).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }));
});
</script>
@endpush