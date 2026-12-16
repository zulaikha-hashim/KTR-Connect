import { useMemo, useState } from 'react';

function initials(name) {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();
}

function buildTree(members) {
  const nodes = new Map(members.map((member) => [member.id, { ...member, children: [] }]));
  const roots = [];

  for (const node of nodes.values()) {
    const parent = nodes.get(node.parent_id);
    if (parent) {
      parent.children.push(node);
    } else {
      roots.push(node);
    }
  }

  return roots;
}

function MemberCard({ member }) {
  const [imageFailed, setImageFailed] = useState(false);

  return (
    <article className="relative z-10 flex min-h-32 w-full flex-col items-center rounded-2xl border border-surface-container bg-surface-container-lowest p-4 text-center shadow-sm md:w-64">
      {member.photo_url && !imageFailed ? (
        <img
          alt=""
          className="mb-3 h-16 w-16 rounded-full object-cover ring-2 ring-primary-fixed"
          onError={() => setImageFailed(true)}
          src={member.photo_url}
        />
      ) : (
        <div
          aria-hidden="true"
          className="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-primary-container font-headline-sm font-bold text-on-primary"
        >
          {initials(member.name)}
        </div>
      )}
      <span className="mb-2 inline-flex rounded-full bg-primary-fixed px-3 py-1 text-xs font-semibold text-on-primary-fixed">
        Tahap {member.level}
      </span>
      <h3 className="font-headline-sm font-bold text-on-surface">{member.name}</h3>
      <p className="mt-1 text-sm font-semibold text-primary">{member.position}</p>
      <a className="mt-2 break-all text-sm text-secondary hover:text-primary hover:underline" href={`mailto:${member.email}`}>
        {member.email}
      </a>
    </article>
  );
}

function TreeNode({ member }) {
  return (
    <div className="flex flex-col items-center">
      <MemberCard member={member} />
      {member.children.length > 0 && (
        <div className="relative mt-6 flex w-full flex-col gap-4 border-l-2 border-outline-variant pl-4 md:mt-8 md:flex-row md:justify-center md:gap-6 md:border-l-0 md:pl-0 md:before:absolute md:before:left-1/2 md:before:-top-8 md:before:h-8 md:before:border-l-2 md:before:border-outline-variant">
          {member.children.map((child) => (
            <div
              className="relative flex justify-center md:px-3 md:before:absolute md:before:-top-8 md:before:left-0 md:before:right-0 md:before:border-t-2 md:before:border-outline-variant"
              key={child.id}
            >
              <TreeNode member={child} />
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

export default function CollegeOrganizationChart({ members }) {
  const roots = useMemo(() => (Array.isArray(members) ? buildTree(members) : []), [members]);

  if (members == null) {
    return (
      <div aria-live="polite" className="rounded-xl bg-surface-container-low px-4 py-10 text-center text-sm text-secondary">
        Loading the college organization chart…
      </div>
    );
  }

  if (roots.length === 0) {
    return (
      <div className="rounded-xl bg-surface-container-low px-4 py-10 text-center text-sm text-secondary">
        The college organization chart is not available yet.
      </div>
    );
  }

  return (
    <div aria-label="College organization chart" className="overflow-x-auto">
      <div className="flex min-w-0 flex-col items-center gap-8 px-1 py-4 md:min-w-max md:px-6">
        {roots.map((root) => <TreeNode key={root.id} member={root} />)}
      </div>
    </div>
  );
}
