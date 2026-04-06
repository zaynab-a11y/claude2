import { PrismaClient, Role, ActivityType } from '@prisma/client'
import bcrypt from 'bcryptjs'

const prisma = new PrismaClient()

async function main() {
  console.log('Seeding database...')

  // Create demo client
  const demoClient = await prisma.client.upsert({
    where: { id: 'demo-client-1' },
    update: {},
    create: {
      id: 'demo-client-1',
      name: 'Demo Company',
      domain: 'democompany.com',
    },
  })

  // Create admin user
  const adminPassword = await bcrypt.hash('admin123', 12)
  await prisma.user.upsert({
    where: { email: 'admin@lorphic.com' },
    update: {},
    create: {
      email: 'admin@lorphic.com',
      password: adminPassword,
      name: 'Admin User',
      role: Role.ADMIN,
    },
  })

  // Create demo client user
  const clientPassword = await bcrypt.hash('demo123', 12)
  await prisma.user.upsert({
    where: { email: 'demo@client.com' },
    update: {},
    create: {
      email: 'demo@client.com',
      password: clientPassword,
      name: 'Demo Client',
      role: Role.CLIENT,
      clientId: demoClient.id,
    },
  })

  // Create keywords
  const keywordsData = [
    { keyword: 'SEO services London', currentPosition: 3, previousPosition: 5, url: '/seo-services' },
    { keyword: 'local SEO agency', currentPosition: 7, previousPosition: 12, url: '/local-seo' },
    { keyword: 'digital marketing agency', currentPosition: 15, previousPosition: 14, url: '/' },
    { keyword: 'technical SEO audit', currentPosition: 4, previousPosition: 4, url: '/technical-seo' },
    { keyword: 'link building services', currentPosition: 9, previousPosition: 18, url: '/link-building' },
    { keyword: 'content marketing', currentPosition: 22, previousPosition: 25, url: '/content' },
    { keyword: 'on-page SEO optimization', currentPosition: 6, previousPosition: 8, url: '/on-page-seo' },
    { keyword: 'keyword research tool', currentPosition: 11, previousPosition: 9, url: '/tools' },
    { keyword: 'backlink analysis', currentPosition: 5, previousPosition: 7, url: '/backlinks' },
    { keyword: 'Google ranking factors', currentPosition: 18, previousPosition: 22, url: '/blog/ranking-factors' },
  ]

  const createdKeywords: string[] = []
  for (const kw of keywordsData) {
    const keyword = await prisma.keyword.create({
      data: {
        ...kw,
        clientId: demoClient.id,
      },
    })
    createdKeywords.push(keyword.id)
  }

  // Create ranking history (last 30 days)
  const now = new Date()
  for (const keywordId of createdKeywords) {
    for (let i = 29; i >= 0; i--) {
      const date = new Date(now)
      date.setDate(date.getDate() - i)
      const basePosition = Math.floor(Math.random() * 20) + 1
      await prisma.rankingHistory.create({
        data: {
          keywordId,
          position: basePosition + Math.floor(Math.random() * 5) - 2,
          date,
        },
      })
    }
  }

  // Create GSC data (last 30 days)
  const queries = [
    'SEO services London',
    'digital marketing agency',
    'local SEO',
    'technical SEO',
    'link building',
  ]
  const pages = [
    '/',
    '/seo-services',
    '/local-seo',
    '/technical-seo',
    '/link-building',
  ]

  for (let i = 29; i >= 0; i--) {
    const date = new Date(now)
    date.setDate(date.getDate() - i)
    const clicks = Math.floor(Math.random() * 150) + 50
    const impressions = Math.floor(Math.random() * 2000) + 500
    const ctr = clicks / impressions
    const position = Math.random() * 15 + 3

    await prisma.gSCData.create({
      data: {
        clientId: demoClient.id,
        clicks,
        impressions,
        ctr,
        position,
        date,
        query: queries[Math.floor(Math.random() * queries.length)],
        page: pages[Math.floor(Math.random() * pages.length)],
      },
    })
  }

  // Create activities
  const activitiesData = [
    { type: ActivityType.BACKLINK, description: 'Acquired 5 new backlinks from high-DA domains (DA 60+)' },
    { type: ActivityType.TECHNICAL, description: 'Fixed 12 broken links across the website' },
    { type: ActivityType.CONTENT, description: 'Published new blog post: "Top 10 SEO Trends 2024"' },
    { type: ActivityType.RANKING, description: 'Keyword "SEO services London" improved from #5 to #3' },
    { type: ActivityType.TECHNICAL, description: 'Improved Core Web Vitals score - LCP reduced to 1.8s' },
    { type: ActivityType.BACKLINK, description: 'Disavowed 23 toxic backlinks from spam domains' },
    { type: ActivityType.CONTENT, description: 'Updated meta descriptions for top 20 landing pages' },
    { type: ActivityType.TECHNICAL, description: 'Implemented schema markup for product pages' },
    { type: ActivityType.BACKLINK, description: 'Guest post published on TechCrunch (DA 94)' },
    { type: ActivityType.RANKING, description: 'Monthly rankings report generated for December 2024' },
    { type: ActivityType.CONTENT, description: 'Optimized 15 blog posts for featured snippets' },
    { type: ActivityType.TECHNICAL, description: 'Fixed duplicate content issues across 8 pages' },
  ]

  for (let i = 0; i < activitiesData.length; i++) {
    const date = new Date(now)
    date.setDate(date.getDate() - i * 2)
    await prisma.activity.create({
      data: {
        ...activitiesData[i],
        clientId: demoClient.id,
        createdAt: date,
      },
    })
  }

  // Create reports
  const reportsData = [
    { title: 'SEO Monthly Report - December 2024', month: 12, year: 2024 },
    { title: 'SEO Monthly Report - November 2024', month: 11, year: 2024 },
    { title: 'SEO Monthly Report - October 2024', month: 10, year: 2024 },
    { title: 'SEO Monthly Report - September 2024', month: 9, year: 2024 },
  ]

  for (const report of reportsData) {
    await prisma.report.create({
      data: {
        ...report,
        clientId: demoClient.id,
      },
    })
  }

  console.log('Database seeded successfully!')
  console.log('\nDemo accounts:')
  console.log('Admin: admin@lorphic.com / admin123')
  console.log('Client: demo@client.com / demo123')
}

main()
  .catch((e) => {
    console.error(e)
    process.exit(1)
  })
  .finally(async () => {
    await prisma.$disconnect()
  })
