<article><h2>Compatibility rules</h2><p>Test a complete configuration before publishing. Remove a rule from the draft to disable it. Earlier published versions remain below.</p>
<form method="post" action="/admin/rules">@csrf
<label>Draft rules<textarea name="rules" rows="18" spellcheck="false">{{ old('rules',json_encode(App\Shop::rules(),JSON_PRETTY_PRINT)) }}</textarea></label>
<div class="fields">@foreach(array_slice(App\Shop::CATEGORIES,0,8) as $category)
<label>{{ $category }}<select name="ids[]" required>
@foreach($variants->where('category',$category)->where('published',true) as $v)<option value="{{ $v->id }}" @selected(in_array($v->id,old('ids',[])))>{{ $v->name }}</option>@endforeach
</select></label>@endforeach</div>
<button name="action" value="test">Test draft</button><button name="action" value="publish">Publish tested draft</button>
</form></article>
@foreach(DB::table('rule_history')->latest('id')->limit(30)->get() as $revision)
<details><summary>Revision {{ $revision->id }} · {{ $revision->created_at }} UTC</summary><textarea readonly rows="12">{{ json_encode(json_decode($revision->rules),JSON_PRETTY_PRINT) }}</textarea></details>
@endforeach
