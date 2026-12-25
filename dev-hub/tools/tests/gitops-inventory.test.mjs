import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {counts,inventoryGroups} from '../../../site/gh-pages/gitops/inventory.mjs';
const entries=JSON.parse(readFileSync(new URL('../../../site/gh-pages/gitops/liens.json',import.meta.url)));
test('every versioned route is preserved exactly once; host and URL counts are distinct',()=>{
  const groups=inventoryGroups(entries);
  assert.equal(groups.length,new Set(entries.map(x=>JSON.stringify([x.env,new URL(x.url).hostname]))).size);
  const actual=groups.flatMap(g=>g.matching);
  assert.deepEqual(actual.map(x=>x.id).sort(),entries.map(x=>x.id).sort());
  assert.equal(counts(actual).entries,entries.length);
  assert.equal(counts(actual).urls,new Set(entries.map(x=>new URL(x.url).href)).size);
  assert.equal(counts(actual).hosts,new Set(entries.map(x=>new URL(x.url).hostname)).size);
  assert.ok(counts(actual).hosts<counts(actual).urls);
});
test('professional route variants group by host and route status remains independent',()=>{
  const groups=inventoryGroups(entries,{env:'Production'});
  const portal=groups.find(g=>g.primary.id==='web-prod');
  assert.ok(portal.routes.some(x=>x.id==='resto-signup'));
  assert.ok(portal.routes.some(x=>x.id==='travel-signup'));
  assert.ok(!portal.routes.some(x=>x.id==='resto-login'));
  const filter=inventoryGroups(entries,{env:'Production',state:'echec',query:'Tijaroq'});
  assert.deepEqual(filter.flatMap(g=>g.matching).map(x=>x.id),['retail-old-signup']);
  assert.equal(filter[0].primary.id,'retail');
});
test('secondary routes and private notes remain searchable within their grouped host',()=>{
  const result=inventoryGroups(entries,{query:'Gvoyage · inscription pro'});
  assert.deepEqual(result.flatMap(g=>g.matching).map(x=>x.id),['travel-signup']);
  assert.equal(result[0].primary.id,'web-prod');
  assert.deepEqual(inventoryGroups(entries,{query:'éléphant',notes:{'travel-login':'Éléphant unique'}})
    .flatMap(g=>g.matching).map(x=>x.id),['travel-login']);
});
test('external tools and historical environments never combine with production host groups',()=>{
  const rows=[{env:'Production',url:'https://a.example/'},{env:'Historique',url:'https://a.example/old'}];
  assert.equal(inventoryGroups(rows).length,2);
  assert.equal(counts(rows).hosts,1);
});
