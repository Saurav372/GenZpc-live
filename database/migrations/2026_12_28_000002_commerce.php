<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration{
 public function up():void{
 Schema::table('users',function($t){
 $t->string('mobile')->nullable()->unique();$t->timestamp('mobile_verified_at')->nullable();
 $t->string('role')->default('customer');$t->json('address')->nullable();
 });
 DB::table('users')->where('admin',true)->update(['role'=>'owner']);
 Schema::table('requests',function($t){$t->string('status')->default('open');$t->text('reply')->nullable();$t->string('signature')->nullable()->index();$t->uuid('reference')->nullable();$t->unique(['user_id','reference']);});
 Schema::create('variants',function($t){
 $t->id();$t->string('sku')->unique();$t->string('name');$t->string('brand');$t->string('category');$t->string('manufacturer');$t->integer('price');$t->integer('regular');$t->integer('stock');$t->integer('reserved')->default(0);$t->integer('threshold')->default(3);$t->integer('cap')->default(99);$t->decimal('gst',5,2);$t->string('hsn')->nullable();$t->boolean('published')->default(false);$t->json('data');$t->integer('version')->default(1);$t->timestamps();
 });
 $state=json_decode(DB::table('shop')->value('state')??'{}',true);
 $old=collect($state['products']??[])->keyBy('sku');
 $base=collect(json_decode(file_get_contents(resource_path('catalog.json')),true))->keyBy('sku');
 foreach($base->keys()->merge($old->keys())->unique() as $sku){
 $p=$old->get($sku);$b=$base->get($sku);$v=$p??$b;
 $data=['product'=>$b['product']??null,'categoryId'=>$b['categoryId']??0,'option'=>$v['option']??'','description'=>$v['description']??'','image'=>$b['image']??'/part-case.svg','specs'=>$p?json_decode($p['specs'],true):$b['specs']];
 DB::table('variants')->insert(['id'=>$b['id']??null,'sku'=>$sku,'name'=>$v['name'],'category'=>$v['category'],'brand'=>$v['brand'],'manufacturer'=>$v['manufacturer']??$v['brand'],'price'=>$p?round($p['price']*100):$b['price'],'regular'=>$p?round($p['regular']*100):$b['regular'],'stock'=>$p['stock']??($b['purchasable']?10:0),'gst'=>$v['gst']??18,'published'=>($p['status']??'Published')==='Published','data'=>json_encode($data),'created_at'=>now(),'updated_at'=>now()]);
 }
 Schema::create('orders',function($t){
 $t->id();$t->uuid('batch')->index();$t->foreignId('user_id')->constrained();$t->string('kind');$t->string('mode');$t->string('status');$t->string('prior')->nullable();$t->integer('attempts')->default(0);$t->string('tracking')->nullable();$t->json('contact');$t->bigInteger('total');$t->bigInteger('initial');$t->bigInteger('paid')->default(0);$t->bigInteger('shipping')->default(0);$t->timestamp('expires')->nullable();$t->foreignId('quote_id')->nullable()->constrained('requests');$t->timestamps();
 });
 Schema::create('order_lines',function($t){$t->id();$t->foreignId('order_id')->constrained();$t->foreignId('variant_id')->constrained();$t->integer('qty');$t->integer('price');$t->json('snapshot');});
 Schema::create('transactions',function($t){$t->id();$t->foreignId('order_id')->constrained();$t->string('reference')->unique();$t->string('channel');$t->bigInteger('amount');$t->timestamp('created_at');});
 Schema::create('journal',function($t){$t->id();$t->foreignId('user_id')->nullable();$t->string('action');$t->string('subject');$t->json('details');$t->timestamp('created_at');});
 Schema::create('reviews',function($t){$t->id();$t->foreignId('user_id')->constrained();$t->unsignedBigInteger('product');$t->integer('rating');$t->text('body');$t->boolean('approved')->default(false);$t->unique(['user_id','product']);$t->timestamps();});
 Schema::create('preferences',function($t){$t->string('name')->primary();$t->json('value');});
 Schema::create('messages',function($t){$t->id();$t->string('recipient');$t->string('subject');$t->text('body');$t->string('status')->default('pending');$t->timestamps();});
 }
 public function down():void{
 foreach(['messages','preferences','reviews','journal','transactions','order_lines','orders','variants'] as $table)Schema::dropIfExists($table);
 Schema::table('requests',function($t){$t->dropUnique(['user_id','reference']);$t->dropIndex(['signature']);$t->dropColumn(['status','reply','signature','reference']);});
 Schema::table('users',function($t){$t->dropUnique(['mobile']);$t->dropColumn(['mobile','mobile_verified_at','role','address']);});
 }
};
