<div class="row-actions">
<a class="text-link" href="{{ route('categories.edit', $category) }}">Изменить</a>
<form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Удалить категорию «{{ $category->name }}»?">@csrf @method('DELETE')<button class="text-button danger">Удалить</button>
</form>
</div>
