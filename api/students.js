import { neon } from '@neondatabase/serverless';
const fields=['roll_no','full_name','email','phone','gender','dob','department','semester','admission_date','status'];
export default async function handler(req,res){
 res.setHeader('Cache-Control','no-store');
 try {
 const sql=neon(process.env.DATABASE_URL);
 if(req.method==='GET') return res.json({data:await sql`SELECT id,roll_no,full_name,email,phone,gender,dob::text AS dob,department,semester,admission_date::text AS admission_date,status FROM students ORDER BY id DESC`});
 if(req.method!=='POST') return res.status(405).json({error:'Method not allowed'});
 if(req.headers.origin && new URL(req.headers.origin).host!==req.headers.host) return res.status(403).json({error:'Invalid origin'});
 const b=typeof req.body==='string'?Object.fromEntries(new URLSearchParams(req.body)):req.body||{};
 const id=Number(b.id); const validId=Number.isSafeInteger(id)&&id>0;
 if(b.action==='delete'&&validId){await sql`DELETE FROM students WHERE id=${id}`;return res.json({success:true});}
 if(!['add','edit'].includes(b.action)||(b.action==='edit'&&!validId)) return res.status(422).json({error:'Invalid action or ID'});
 const v=fields.map(k=>String(b[k]??'').trim());
 if(v.some(x=>!x)||!/^\S+@\S+\.\S+$/.test(v[2])||!['Female','Male','Other','Prefer not to say'].includes(v[4])||!['1','2','3','4','5','6','7','8'].includes(v[7])||!['Active','Inactive','Graduated'].includes(v[9])) return res.status(422).json({error:'Check all fields and selections'});
 if(b.action==='add') await sql.query('INSERT INTO students ('+fields.join(',')+') VALUES ('+fields.map((_,i)=>'$'+(i+1)).join(',')+')',v);
 else await sql.query('UPDATE students SET '+fields.map((k,i)=>k+'=$'+(i+1)).join(',')+' WHERE id=$11',[...v,id]);
 return res.json({success:true});
 }catch(e){return res.status(500).json({error:e.code==='23505'?'Roll number already exists.':'Database operation failed. Check connection and field values.'});}
}
