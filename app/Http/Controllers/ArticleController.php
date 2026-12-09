<?php

namespace App\Http\Controllers;

use App\Http\Requests\Article\CreateArticleRequest;
use App\Http\Requests\Article\ListArticlesRequest;
use App\Http\Requests\Article\UpdateArticleRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Gestion du catalogue d'articles.
 *
 * Pas de suppression : un article est référencé par les stocks et par l'historique.
 */
class ArticleController extends Controller
{
    /**
     * GET /api/articles : liste paginée, filtrable par texte et par fourchette de prix.
     */
    public function index(ListArticlesRequest $request): AnonymousResourceCollection
    {
        $articles = Article::query()
            ->search($request->search())
            ->priceBetween($request->minPrice(), $request->maxPrice())
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return ArticleResource::collection($articles);
    }

    /**
     * POST /api/articles
     */
    public function store(CreateArticleRequest $request): JsonResponse
    {
        $article = Article::query()->create($request->validated());

        return ArticleResource::make($article)->response()->setStatusCode(201);
    }

    /**
     * GET /api/articles/{article}
     */
    public function show(Article $article): ArticleResource
    {
        return ArticleResource::make($article);
    }

    /**
     * PATCH /api/articles/{article}
     */
    public function update(UpdateArticleRequest $request, Article $article): ArticleResource
    {
        $article->update($request->validated());

        return ArticleResource::make($article);
    }
}
