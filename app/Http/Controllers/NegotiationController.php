<?php

namespace App\Http\Controllers;

use App\Models\Negotiation;
use App\Http\Requests\StorenegotiationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\BillingOperation;

class NegotiationController extends Controller
{
    /**
     * Lista as negociações com os dados da operação vinculada.
     */
    public function index()
    {
        $negotiations = Negotiation::with('operation.cliente')->latest()->paginate(15);
        return view('negotiations.index', compact('negotiations'));
    }

    public function create(Request $request)
    {
        $selectedOperationId = $request->query('operation_id');
        $selectedOperation = null;

        // Se veio um operation_id pré-selecionado, carrega só ele para exibir
        if ($selectedOperationId) {
            $selectedOperation = BillingOperation::with('cliente')->find($selectedOperationId);
        }

        return view('negotiations.create', compact('selectedOperation', 'selectedOperationId'));
    }

    /**
     * Busca operações por nome do cliente via AJAX (para o Select2).
     */
    public function searchOperations(Request $request)
    {
        $query = trim($request->query('q', ''));
        $page = (int) $request->query('page', 1);
        $perPage = 10;

        $operationsQuery = BillingOperation::query()
            ->join('clientes_inadimplentes', 'billing_operations.cliente_id_omie', '=', 'clientes_inadimplentes.cliente_id_omie')
            ->select('billing_operations.*');

        if (strlen($query) >= 3) {
            // Busca: retorna TODOS os resultados correspondentes sem limite
            $operations = $operationsQuery
                ->whereHas('cliente', function ($q) use ($query) {
                    $q->whereRaw('LOWER(nome) LIKE ?', ['%' . mb_strtolower($query) . '%']);
                })
                ->orderBy('clientes_inadimplentes.nome')
                ->get();

            $results = $operations->map(function ($op) {
                return [
                    'id'   => $op->id,
                    'text' => $op->cliente?->nome ?? "Operação #{$op->id}",
                ];
            });

            return response()->json([
                'results' => $results,
                'hasMore' => false,
                'page'    => $page,
            ]);
        }

        // Browse: paginação 10 por página, ordem alfabética
        $operations = $operationsQuery
            ->orderBy('clientes_inadimplentes.nome')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage + 1)   // busca 1 a mais para saber se há próxima página
            ->get();

        $hasMore = $operations->count() > $perPage;
        $items   = $operations->take($perPage);

        $results = $items->map(function ($op) {
            return [
                'id'   => $op->id,
                'text' => $op->cliente?->nome ?? "Operação #{$op->id}",
            ];
        });

        return response()->json([
            'results' => $results,
            'hasMore' => $hasMore,
            'page'    => $page,
        ]);
    }

    /**
     * Armazena uma nova negociação.
     */
    public function store(StorenegotiationRequest $request)
    {
        $negotiation = Negotiation::create($request->validated());

        return redirect()->route('negotiations.index')->with('success', 'Negociação criada com sucesso!');
    }

    /**
     * Exibe uma negociação específica.
     */
    public function show(Negotiation $negotiation)
    {
        return view('negotiations.show', compact('negotiation'));
    }

    /**
     * Exibe o formulário de edição.
     */
    public function edit(Negotiation $negotiation)
    {
        // Carrega apenas a operação já vinculada à negociação para exibição inicial
        $negotiation->load('operation.cliente');
        return view('negotiations.edit', compact('negotiation'));
    }

    /**
     * Atualiza uma negociação existente.
     */
    public function update(StorenegotiationRequest $request, Negotiation $negotiation)
    {
        $negotiation->update($request->validated());

        return redirect()->route('negotiations.index')->with('success', 'Negociação atualizada!');
    }

    /**
     * Remove uma negociação.
     */
    public function destroy(Negotiation $negotiation)
    {
        $negotiation->delete();

        return redirect()->route('negotiations.index')->with('success', 'Negociação removida com sucesso.');
    }
}